<?php

declare(strict_types=1);

namespace App\Domain;

use function Safe\preg_replace;

/**
 * A word or short phrase a matter is found by again ("contract", "car", "mortgage"): 1 to 40
 * characters, not only spaces, one line; kept as typed (trimmed, spaces made single). Two tags
 * are the same when they differ only in case or accents (`key()`).
 */
final readonly class Tag
{
    public const int MAX = 40;
    public const int MAX_PER_MATTER = 20;

    private function __construct(private string $text)
    {
    }

    /** The tag, or why the text is none. */
    public static function from(string $text): self|InvalidInput
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $text === '' || mb_strlen($text) > self::MAX
            ? new InvalidInput('INVALID_TAG', ['input', 'tags'], 'A tag is 1 to 40 characters, not only spaces.')
            : new self($text);
    }

    /**
     * A matter's tags from what was typed: each checked, the same tag twice kept once (the first
     * spelling), at most 20.
     *
     * @param list<string> $texts
     * @return list<self>|InvalidInput
     */
    public static function listFrom(array $texts): array|InvalidInput
    {
        $tags = [];
        foreach ($texts as $text) {
            $tag = self::from($text);
            if ($tag instanceof InvalidInput) {
                return $tag;
            }
            $tags[$tag->key()] ??= $tag;
        }
        if (count($tags) > self::MAX_PER_MATTER) {
            return new InvalidInput('TOO_MANY_TAGS', ['input', 'tags'], 'A matter has at most 20 tags.');
        }

        return array_values($tags);
    }

    public function asString(): string
    {
        return $this->text;
    }

    /** What two spellings of the same tag share: case and accents ignored. */
    public function key(): string
    {
        return Words::fold($this->text);
    }
}
