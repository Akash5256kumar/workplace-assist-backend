<?php

namespace App\Support;

/**
 * Name helpers for spoken and push text ("{first name} Sir", contract v3 §7).
 */
final class PersonName
{
    public static function first(string $name): string
    {
        $trimmed = trim($name);

        return $trimmed === '' ? '' : (preg_split('/\s+/u', $trimmed)[0] ?? $trimmed);
    }
}
