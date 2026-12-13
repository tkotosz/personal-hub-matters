<?php

declare(strict_types=1);

namespace App\Application\ListMatters\Component;

use App\Application\ListMatters\Data\ListQuery;
use App\Application\Views\MatterPage;
use App\Application\Views\MatterViews;

/** The page read. The store can be down: that throws. */
final readonly class ReadPage
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(ListQuery $query): MatterPage
    {
        return $this->views->page($query->list, $query->words, $query->first, $query->offset);
    }
}
