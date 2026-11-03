<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Models\Device;
use App\Models\EmployeeLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_gets_a_bengali_push_and_can_read_notifications(): void
    {
        $assistant = User::factory()->designatedAssistant()->create(['preferred_language' => Language::Bengali]);
        Device::query()->create(['user_id' => $assistant->id, 'token' => 'asst-token', 'platform' => 'android']);
        $employee = User::factory()->create([
            'name' => 'Akash Kumar',
            'location_id' => EmployeeLocation::factory()->create(['room' => 'Desk 14'])->id,
        ]);

        $this->api($employee)->postJson('/api/v1/requests', ['categoryId' => $this->category()->id])->assertCreated();

        $push = collect($this->sentPushes)->firstWhere('message.data.type', 'incoming_request');
        $this->assertSame('নতুন অনুরোধ', $push['message']->title);
        $this->assertSame('Akash স্যার (Desk 14) চা চেয়েছেন', $push['message']->body);
        $list = $this->api($assistant)->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonPath('data.0.type', 'new_request')
            ->assertJsonPath('data.0.employeeName', 'Akash Kumar')
            ->assertJsonPath('data.0.categoryName.bn', 'চা')
            ->assertJsonPath('data.0.employeeRoom', 'Desk 14')
            ->assertJsonPath('data.0.preview', null)
            ->assertJsonPath('data.0.isRead', false);

        $this->api($assistant)->patchJson('/api/v1/notifications/'.$list->json('data.0.id').'/read')->assertOk();
        $this->api($assistant)->getJson('/api/v1/notifications')->assertJsonPath('data.0.isRead', true);
    }

    public function test_device_tokens_move_to_the_last_signed_in_user(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->api($first)->postJson('/api/v1/devices', ['token' => 'shared', 'platform' => 'ios'])->assertCreated();
        $this->api($second)->postJson('/api/v1/devices', ['token' => 'shared', 'platform' => 'ios'])->assertCreated();

        $this->assertSame($second->id, Device::query()->where('token', 'shared')->value('user_id'));
    }
}
