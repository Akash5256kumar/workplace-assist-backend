<?php

namespace App\Services\Speech;

/**
 * Bengali / Hindi / English speech recognition with language detection (FR-23).
 * Audio is 16 kHz mono 16-bit WAV, as recorded by the app.
 */
interface SpeechToText
{
    public function transcribe(string $wavBytes): Transcript;
}
