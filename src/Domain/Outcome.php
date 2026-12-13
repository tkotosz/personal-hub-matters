<?php

declare(strict_types=1);

namespace App\Domain;

/** The line a matter is closed with ("Booked for Dec 22, reference 4471"): at most 500 characters; blank means none. */
final readonly class Outcome
{
    public const int MAX = 500;

    /** The outcome, trimmed (null for a blank one), or why it is too long. */
    public static function from(?string $text): string|InvalidInput|null
    {
        $text = trim($text ?? '');
        if (mb_strlen($text) > self::MAX) {
            return new InvalidInput('INVALID_OUTCOME', ['outcome'], 'An outcome line is at most 500 characters.');
        }

        return $text === '' ? null : $text;
    }
}
