<?php

namespace App\Services\Speech;

use Illuminate\Support\Facades\Cache;

/**
 * Offline demo provider: playable placeholder audio, canned transcriptions
 * (same samples as the app's mock server) and deterministic translation:
 * canned English for the voice samples, otherwise the text tagged with the
 * target language, e.g. "(bn) Please make it strong".
 */
class FakeSpeechProvider implements SpeechToText, TextToSpeech, Translator
{
    /**
     * @var list<array{lang: string, transcription: string, translation: string}>
     */
    private const VOICE_SAMPLES = [
        ['lang' => 'bn', 'transcription' => 'স্যার, আপনার চা তৈরি।', 'translation' => 'Sir, your tea is ready.'],
        ['lang' => 'hi', 'transcription' => 'Sir, main chai lekar aa raha hoon.', 'translation' => 'Sir, I am bringing the tea.'],
        ['lang' => 'bn', 'transcription' => 'আমি পাঁচ মিনিটের মধ্যে আসছি।', 'translation' => 'I will come within five minutes.'],
        ['lang' => 'hi', 'transcription' => 'Sir, pen abhi khatam ho gaye hain, thodi der mein laata hoon.', 'translation' => 'Sir, the pens have run out right now, I will bring them shortly.'],
    ];

    public function synthesize(string $text): SynthesizedAudio
    {
        $durationMs = WavFactory::estimateSpeechMs($text);

        return new SynthesizedAudio(WavFactory::tone($durationMs), 'wav', $durationMs, 'fake');
    }

    public function transcribe(string $wavBytes): Transcript
    {
        $index = Cache::increment('fake-speech-cycle') - 1;
        $sample = self::VOICE_SAMPLES[$index % count(self::VOICE_SAMPLES)];
        Cache::put('fake-speech-last-translation:'.md5($sample['transcription']), ['lang' => $sample['lang'], 'translation' => $sample['translation']]);

        return new Transcript($sample['lang'], $sample['transcription']);
    }

    public function translate(string $text, string $target, ?string $source = null): array
    {
        $canned = Cache::get('fake-speech-last-translation:'.md5($text));
        $canned = is_array($canned) ? $canned : null;
        $source ??= $canned['lang'] ?? $this->detect($text);
        if ($source === $target) {
            return ['text' => $text, 'sourceLanguage' => $source];
        }
        if ($target === 'en' && $canned !== null) {
            return ['text' => $canned['translation'], 'sourceLanguage' => $source];
        }

        return ['text' => "({$target}) {$text}", 'sourceLanguage' => $source];
    }

    private function detect(string $text): string
    {
        return match (true) {
            (bool) preg_match('/\p{Bengali}/u', $text) => 'bn',
            (bool) preg_match('/\p{Devanagari}/u', $text) => 'hi',
            default => 'en',
        };
    }
}
