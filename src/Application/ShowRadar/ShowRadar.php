<?php

declare(strict_types=1);

namespace App\Application\ShowRadar;

use App\Application\ShowRadar\Component\ReadRadar;
use App\Application\ShowRadar\Data\Radar;
use App\Application\ShowRadar\Data\RadarQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the radar, deadlines by how near they are. */
final readonly class ShowRadar
{
    /** @return Pipeline<RadarQuery, Radar, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(RadarQuery::class, 'Show radar')
            ->pipe(ReadRadar::class);
    }
}
