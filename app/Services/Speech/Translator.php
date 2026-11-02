<?php

namespace App\Services\Speech;

/**
 * Translation into English for employees (FR-24, decision #8).
 */
interface Translator
{
    /**
     * @return array{text: string, sourceLanguage: string}
     */
    public function toEnglish(string $text, ?string $sourceLanguage = null): array;
}
