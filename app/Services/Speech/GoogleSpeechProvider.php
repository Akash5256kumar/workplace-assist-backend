<?php

namespace App\Services\Speech;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Google Cloud Text-to-Speech, Speech-to-Text and Translation (REST, API key).
 * SPEC OPEN ITEM: BRD §28.8 — provider to be confirmed after quality testing.
 */
class GoogleSpeechProvider implements SpeechToText, TextToSpeech, Translator
{
    public function __construct(private readonly string $apiKey) {}

    public function synthesize(string $text): SynthesizedAudio
    {
        $response = Http::timeout(30)->post('https://texttospeech.googleapis.com/v1/text:synthesize?key='.$this->apiKey, [
            'input' => ['text' => $text],
            'voice' => ['languageCode' => config('workplace.speech.tts_language'), 'name' => config('workplace.speech.tts_voice')],
            'audioConfig' => ['audioEncoding' => 'MP3'],
        ])->throw();

        return new SynthesizedAudio(
            base64_decode((string) $response->json('audioContent')),
            'mp3',
            WavFactory::estimateSpeechMs($text),
            'google',
        );
    }

    /**
     * Recognises in every supported language in parallel and keeps the most
     * confident result: Google's single-request auto-detect leans towards the
     * primary language and mis-transcribes Hindi spoken to a Bengali model.
     */
    public function transcribe(string $wavBytes): Transcript
    {
        $languages = config('workplace.speech.stt_languages');
        $audio = base64_encode($wavBytes);
        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $language) => $pool->as($language)->timeout(60)->post('https://speech.googleapis.com/v1/speech:recognize?key='.$this->apiKey, [
                'config' => [
                    'encoding' => 'LINEAR16',
                    'sampleRateHertz' => 16000,
                    'languageCode' => $language,
                    'enableAutomaticPunctuation' => true,
                ],
                'audio' => ['content' => $audio],
            ]),
            $languages,
        ));

        $best = null;
        foreach ($languages as $language) {
            $response = $responses[$language];
            if (! $response instanceof Response || ! $response->successful()) {
                continue;
            }
            $alternative = $response->json('results.0.alternatives.0');
            if ($alternative === null) {
                continue;
            }
            $text = (string) $alternative['transcript'];
            // Confidence isn't comparable across models, so weight it by how much
            // of the transcript is in the language's own script.
            $score = (float) ($alternative['confidence'] ?? 0) * $this->scriptRatio($text, substr($language, 0, 2));
            if ($best === null || $score > $best['score']) {
                $best = ['language' => substr($language, 0, 2), 'text' => $text, 'score' => $score];
            }
        }

        if ($best === null) {
            throw new RuntimeException('No speech recognised.');
        }

        return new Transcript($best['language'], $best['text']);
    }

    /**
     * Share of letters written in the script of [$language] (bn / hi / en).
     */
    private function scriptRatio(string $text, string $language): float
    {
        $letters = preg_match_all('/\p{L}/u', $text);
        if ($letters === 0) {
            return 0.0;
        }
        $pattern = match ($language) {
            'bn' => '/\p{Bengali}/u',
            'hi' => '/\p{Devanagari}/u',
            default => '/\p{Latin}/u',
        };

        return preg_match_all($pattern, $text) / $letters;
    }

    public function translate(string $text, string $target, ?string $source = null): array
    {
        if ($source === $target) {
            return ['text' => $text, 'sourceLanguage' => $source];
        }

        $response = Http::timeout(30)->post('https://translation.googleapis.com/language/translate/v2?key='.$this->apiKey, array_filter([
            'q' => $text,
            'target' => $target,
            'source' => $source,
            'format' => 'text',
        ]))->throw();

        $detected = $source ?? substr((string) $response->json('data.translations.0.detectedSourceLanguage', $target), 0, 2);
        if ($detected === $target) {
            return ['text' => $text, 'sourceLanguage' => $detected];
        }

        return [
            'text' => html_entity_decode((string) $response->json('data.translations.0.translatedText'), ENT_QUOTES),
            'sourceLanguage' => $detected,
        ];
    }
}
