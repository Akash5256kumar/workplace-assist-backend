<?php

namespace App\Jobs;

use App\Enums\ProcessingStatus;
use App\Events\RequestUpdated;
use App\Models\ServiceRequest;
use App\Services\AudioStorage;
use App\Services\RequestLifecycle;
use App\Services\Speech\TextToSpeech;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Hinglish announcement for a new request (FR-21). Retries with backoff;
 * after the last failure the request stays usable with a retry option.
 */
class GenerateRequestAudio implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5];

    public function __construct(public readonly int $requestId) {}

    public function handle(TextToSpeech $tts, AudioStorage $storage, RequestLifecycle $lifecycle): void
    {
        $request = ServiceRequest::query()->with(['audio', 'assistant', 'category'])->findOrFail($this->requestId);
        $audio = $request->audio;
        $audio->update(['processing_status' => ProcessingStatus::Processing, 'processing_error' => null]);

        $result = $tts->synthesize($audio->script_text);
        $audio->update([
            'audio_path' => $storage->put('requests/'.$request->id, $result->bytes, $result->extension),
            'audio_provider' => $result->provider,
            'duration_ms' => $result->durationMs,
            'processing_status' => ProcessingStatus::Completed,
        ]);

        $lifecycle->notifyAssistantOfNewRequest($request);
        event(RequestUpdated::for($request));
    }

    public function failed(Throwable $exception): void
    {
        $request = ServiceRequest::query()->with(['audio', 'assistant', 'category'])->find($this->requestId);
        if ($request === null) {
            return;
        }
        $request->audio?->update(['processing_status' => ProcessingStatus::Failed, 'processing_error' => $exception->getMessage()]);
        // Audio failure must not block request handling (§10.5).
        app(RequestLifecycle::class)->notifyAssistantOfNewRequest($request);
        event(RequestUpdated::for($request));
    }
}
