<?php

declare(strict_types=1);

namespace App\Application\PurgeMatters;

use App\Application\PurgeMatters\Component\PurgeOld;
use App\Application\PurgeMatters\Data\Purged;
use App\Application\PurgeMatters\Data\PurgeRound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case behind the worker's daily purge: matters deleted more than 30 days ago removed for good. */
final readonly class PurgeMatters
{
    /** @return Pipeline<PurgeRound, Purged, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PurgeRound::class, 'Purge matters')
            ->pipe(PurgeOld::class);
    }
}
