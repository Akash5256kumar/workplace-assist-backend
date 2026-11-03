<?php

namespace App\Services\Speech;

/**
 * Translation into the recipient's preferred language (contract v3 §4; was
 * English only, decision #8). Bengali / Hindi / English.
 */
interface Translator
{
    /**
     * Translates [$text] into [$target] (`en` / `bn` / `hi`). When the source
     * language (given or detected) equals the target, the original is returned.
     *
     * @return array{text: string, sourceLanguage: string}
     */
    public function translate(string $text, string $target, ?string $source = null): array;
}
