<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Component;

use App\Application\CreateMatter\Data\CheckedMatter;
use App\Application\CreateMatter\Data\NewMatter;
use App\Application\Shared\ReadInput;
use App\Domain\InvalidInput;
use App\Domain\Tag;
use App\Domain\Timing;
use App\Domain\Title;

/** The title, the time and the tags checked: a matter can be made of them, or why not. */
final readonly class CheckNewMatter
{
    public function __invoke(NewMatter $new): CheckedMatter|InvalidInput
    {
        $title = Title::from($new->title);
        if ($title instanceof InvalidInput) {
            return $title;
        }
        $timing = ReadInput::timing($new->time);
        if (!$timing instanceof Timing) {
            return $timing;
        }
        $tags = Tag::listFrom($new->tags);

        return $tags instanceof InvalidInput ? $tags : new CheckedMatter($title, $timing, $tags);
    }
}
