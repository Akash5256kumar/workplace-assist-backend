<?php

namespace App\Services\Speech;

/**
 * Audio produced by a text-to-speech provider.
 */
final readonly class SynthesizedAudio
{
    public function __construct(
        public string $bytes,
        public string $extension,
        public int $durationMs,
        public string $provider,
    ) {}
}
