<?php

namespace App\Support;

/**
 * Removes personal details from customer text before it leaves for the AI provider.
 * Pattern based: it catches emails, payment cards, IBANs and phone numbers, not names.
 */
class PiiRedactor
{
    public static function redact(string $text, bool $force = false): string
    {
        if (! $force && ! config('security.redact_pii', true)) {
            return $text;
        }

        $text = preg_replace('/[\p{L}\p{N}._%+-]+@[\p{L}\p{N}.-]+\.\p{L}{2,}/u', '[email]', $text) ?? $text;
        $text = preg_replace('/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){3,7}(?: ?[A-Z0-9]{1,3})?\b/', '[iban]', $text) ?? $text;
        // Only digit runs that pass the card checksum, so order numbers survive.
        $text = preg_replace_callback(
            '/(?<!\d)(?:\d[ -]?){12,18}\d(?!\d)/',
            fn (array $match): string => self::passesLuhn(preg_replace('/\D/', '', $match[0])) ? '[card]' : $match[0],
            $text,
        ) ?? $text;

        // International (+...) or local mobile (0...) numbers; dates and ids do not start that way.
        return preg_replace('/(?<![\w-])(?:\+|00|0)\d(?:[ -]?\d){7,13}(?![\w-])/', '[phone]', $text) ?? $text;
    }

    private static function passesLuhn(string $digits): bool
    {
        $sum = 0;
        foreach (str_split(strrev($digits)) as $position => $digit) {
            $value = (int) $digit * ($position % 2 === 1 ? 2 : 1);
            $sum += $value > 9 ? $value - 9 : $value;
        }

        return $sum % 10 === 0;
    }
}
