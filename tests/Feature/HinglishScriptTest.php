<?php

namespace Tests\Feature;

use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Services\HinglishScript;
use Tests\TestCase;

/**
 * Contract v3 §7: short announcement — first name, cabin and item only.
 */
class HinglishScriptTest extends TestCase
{
    private function request(string $room, string $iconKey = 'tea', ?int $quantity = null): ServiceRequest
    {
        $request = new ServiceRequest([
            'employee_snapshot' => ['name' => 'Gaurav Kumar Singh', 'designation' => 'CTO', 'department' => 'Tech', 'floor' => '3', 'room' => $room],
            'quantity' => $quantity,
            'guest_count' => 4,
            'additional_note' => 'Less sugar',
        ]);

        return $request->setRelation('category', new RequestCategory(['icon_key' => $iconKey, 'name' => ['en' => $iconKey === 'call' ? 'Call to cabin' : 'Tea']]));
    }

    public function test_numeric_room_is_read_as_a_cabin_number(): void
    {
        $this->assertSame(
            'Gaurav Sir, Cabin Number 2 ne 1 tea ka request bheja hai. Please jaldi pahuncha dijiye.',
            app(HinglishScript::class)->forRequest($this->request(' 2 ', quantity: 1)),
        );
    }

    public function test_text_room_is_read_as_written_without_quantity(): void
    {
        $this->assertSame(
            'Gaurav Sir, Meeting Room 3 ne tea ka request bheja hai. Please jaldi pahuncha dijiye.',
            app(HinglishScript::class)->forRequest($this->request('Meeting Room 3')),
        );
    }

    public function test_call_variant(): void
    {
        $this->assertSame(
            'Gaurav Sir, Cabin Number 12 se aapko bula rahe hain. Please jaldi aa jaiye.',
            app(HinglishScript::class)->forRequest($this->request('12', 'call')),
        );
    }

    public function test_reply_uses_the_first_name(): void
    {
        $this->assertSame('Gaurav Sir ka message: Two cups', app(HinglishScript::class)->forReply('Gaurav Kumar Singh', 'Two cups'));
    }
}
