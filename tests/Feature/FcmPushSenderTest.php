<?php

namespace Tests\Feature;

use App\Services\Push\FcmPushSender;
use App\Services\Push\PushMessage;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Mockery;
use Tests\TestCase;

class FcmPushSenderTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function sent(PushMessage $message): array
    {
        $captured = null;
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('sendMulticast')->once()->andReturnUsing(function (CloudMessage $m) use (&$captured) {
            $captured = $m;

            return MulticastSendReport::withItems([]);
        });
        (new FcmPushSender($messaging))->send(['token'], $message);

        return json_decode(json_encode($captured), true);
    }

    public function test_a_ring_also_shows_as_an_alert_on_ios(): void
    {
        $payload = $this->sent(new PushMessage('Akash Sir', 'Tea', ['type' => 'incoming_request'], dataOnly: true, collapseKey: 'request-1'));

        $this->assertArrayNotHasKey('notification', $payload);
        $this->assertSame('request-1', $payload['android']['collapse_key']);
        $this->assertSame('request-1', $payload['apns']['headers']['apns-collapse-id']);
        $this->assertSame(['title' => 'Akash Sir', 'body' => 'Tea'], $payload['apns']['payload']['aps']['alert']);
    }

    public function test_a_silent_cancel_carries_no_ios_alert(): void
    {
        $payload = $this->sent(new PushMessage('', '', ['type' => 'incoming_request_cancel'], dataOnly: true, collapseKey: 'request-1'));

        $this->assertArrayNotHasKey('apns', $payload);
    }
}
