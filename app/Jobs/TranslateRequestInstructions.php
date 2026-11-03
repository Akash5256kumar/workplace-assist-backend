<?php

namespace App\Jobs;

use App\Events\RequestUpdated;
use App\Models\ServiceRequest;
use App\Services\Speech\Translator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Request instructions → the assigned assistant's language (contract v3 §4).
 * Best effort: after the last failure the translation simply stays null and
 * the assistant sees the original.
 */
class TranslateRequestInstructions implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5];

    public function __construct(public readonly int $requestId) {}

    public function handle(Translator $translator): void
    {
        $request = ServiceRequest::query()->with('assistant')->find($this->requestId);
        if ($request === null || blank($request->additional_note)) {
            return;
        }
        $target = $request->assistant->preferred_language->value;
        // Already translated for this assistant (e.g. re-dispatched after a handover).
        if ($request->instructions_translation_language === $target) {
            return;
        }

        $translation = $translator->translate((string) $request->additional_note, $target);
        $request->update([
            'instructions_translation' => $translation['text'],
            'instructions_translation_language' => $target,
        ]);
        event(RequestUpdated::for($request));
    }
}
