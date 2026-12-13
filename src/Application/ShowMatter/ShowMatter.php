<?php

declare(strict_types=1);

namespace App\Application\ShowMatter;

use App\Application\ShowMatter\Component\FindMatter;
use App\Application\ShowMatter\Data\MatterQuery;
use App\Application\Views\MatterView;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: a matter's page (items, links, what it waits for, its occurrences). */
final readonly class ShowMatter
{
    /** @return Pipeline<MatterQuery, MatterView, NotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MatterQuery::class, 'Show matter')
            ->pipe(FindMatter::class);
    }
}
