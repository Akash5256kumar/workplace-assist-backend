<?php

namespace App\Services\Speech;

/**
 * Speech-to-text result: detected language code (bn / hi / en) and text.
 */
final readonly class Transcript
{
    public function __construct(public string $language, public string $text) {}
}
