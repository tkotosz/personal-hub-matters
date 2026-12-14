<?php

declare(strict_types=1);

namespace App\Domain;

use Normalizer;

use function Safe\preg_replace;

/** Text folded for matching: lower case, accents taken off, every run of spaces one space, trimmed. */
final readonly class Words
{
    public static function fold(string $text): string
    {
        $lower = mb_strtolower($text);
        $decomposed = Normalizer::normalize($lower, Normalizer::FORM_D);
        $plain = preg_replace('/\\p{Mn}+/u', '', is_string($decomposed) ? $decomposed : $lower);

        return trim(preg_replace('/\\s+/u', ' ', $plain));
    }
}
