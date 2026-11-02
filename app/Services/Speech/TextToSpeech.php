<?php

namespace App\Services\Speech;

/**
 * Hinglish text-to-speech for request announcements (FR-21, decision #7).
 */
interface TextToSpeech
{
    public function synthesize(string $text): SynthesizedAudio;
}
