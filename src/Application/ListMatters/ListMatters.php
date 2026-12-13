<?php

declare(strict_types=1);

namespace App\Application\ListMatters;

use App\Application\ListMatters\Component\ReadPage;
use App\Application\ListMatters\Data\ListQuery;
use App\Application\Views\MatterPage;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: a page of matters (the shelf, recent, found, closed, deleted). */
final readonly class ListMatters
{
    /** @return Pipeline<ListQuery, MatterPage, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListQuery::class, 'List matters')
            ->pipe(ReadPage::class);
    }
}
