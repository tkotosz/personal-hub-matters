<?php

declare(strict_types=1);

namespace App\Application\ListTags\Component;

use App\Application\ListTags\Data\Tags;
use App\Application\ListTags\Data\TagsQuery;
use App\Application\Views\MatterViews;

/** The tags counted. The store can be down: that throws. */
final readonly class CountTags
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(TagsQuery $query): Tags
    {
        return new Tags($this->views->tags());
    }
}
