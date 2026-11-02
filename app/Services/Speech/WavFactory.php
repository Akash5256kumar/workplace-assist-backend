<?php

namespace App\Services\Speech;

/**
 * Builds small PCM WAV files. Used by the fake TTS so announcements are real,
 * playable audio of the expected length in demo mode.
 */
final class WavFactory
{
    public static function tone(int $durationMs, int $sampleRate = 8000): string
    {
        $samples = (int) ($sampleRate * $durationMs / 1000);
        $data = '';
        for ($i = 0; $i < $samples; $i++) {
            // Soft 440 Hz beep for the first 150 ms, then near-silence.
            $value = $i < $sampleRate * 0.15 ? (int) (128 + 40 * sin(2 * M_PI * 440 * $i / $sampleRate)) : 128;
            $data .= chr($value);
        }

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, $sampleRate, $sampleRate, 1, 8)
            .'data'.pack('V', strlen($data)).$data;
    }

    /**
     * Rough spoken length of a text (~380 ms per word), clamped to 1.5–30 s.
     */
    public static function estimateSpeechMs(string $text): int
    {
        $words = count(preg_split('/\s+/', trim($text)) ?: []);

        return max(1500, min(30000, $words * 380));
    }
}
