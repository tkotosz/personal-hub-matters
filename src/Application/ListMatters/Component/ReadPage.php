<?php

declare(strict_types=1);

namespace App\Application\ListMatters\Component;

use App\Application\ListMatters\Data\ListQuery;
use App\Application\Views\MatterPage;
use App\Application\Views\MatterViews;
use App\Domain\InvalidInput;
use App\Domain\Tag;

/** The page read; a tag that cannot be one has no matters. The store can be down: that throws. */
final readonly class ReadPage
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(ListQuery $query): MatterPage
    {
        $tag = $query->tag === null || trim($query->tag) === '' ? null : Tag::from($query->tag);
        if ($tag instanceof InvalidInput) {
            return new MatterPage([], false, 0);
        }

        return $this->views->page($query->list, $query->words, $query->first, $query->offset, $tag);
    }
}
