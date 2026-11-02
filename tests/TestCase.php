<?php

namespace Tests;

use App\Models\RequestCategory;
use App\Models\User;
use App\Services\Push\PushMessage;
use App\Services\Push\PushSender;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pushes captured instead of sent.
     *
     * @var list<array{tokens: list<string>, message: PushMessage}>
     */
    protected array $sentPushes = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('audio');
        $this->app->instance(PushSender::class, new class($this) implements PushSender
        {
            public function __construct(private readonly TestCase $test) {}

            public function send(array $tokens, PushMessage $message): array
            {
                $this->test->recordPush($tokens, $message);

                return [];
            }
        });
    }

    /**
     * @param  list<string>  $tokens
     */
    public function recordPush(array $tokens, PushMessage $message): void
    {
        $this->sentPushes[] = ['tokens' => $tokens, 'message' => $message];
    }

    /**
     * Plain-text Sanctum token per user id, reused across calls.
     *
     * @var array<int, string>
     */
    private array $tokens = [];

    /**
     * Next request runs as [$user] with a real Sanctum token. Guards are reset
     * because the test app otherwise keeps the first authenticated user.
     */
    protected function api(User $user): static
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->tokens[$user->id] ??= $user->createToken('test')->plainTextToken;

        return $this->withToken($this->tokens[$user->id]);
    }

    protected function category(): RequestCategory
    {
        return RequestCategory::factory()->create();
    }

    protected function assertApiError(TestResponse $response, int $status, string $code): void
    {
        $response->assertStatus($status)->assertJsonPath('success', false)->assertJsonPath('error.code', $code);
    }
}
