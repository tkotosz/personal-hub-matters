<?php

declare(strict_types=1);

namespace App\Domain;

/** What a matter is called: 1 to 200 characters, not only spaces; kept trimmed. */
final readonly class Title
{
    public const int MAX = 200;

    private function __construct(private string $text)
    {
    }

    /** The title, or why the text is none. */
    public static function from(string $text): self|InvalidInput
    {
        $text = trim($text);

        return $text === '' || mb_strlen($text) > self::MAX
            ? new InvalidInput('INVALID_TITLE', ['input', 'title'], 'A title is 1 to 200 characters, not only spaces.')
            : new self($text);
    }

    public function asString(): string
    {
        return $this->text;
    }
}
