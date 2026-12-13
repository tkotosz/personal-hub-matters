<?php

declare(strict_types=1);

namespace App\Application\ShowRadar\Component;

use App\Application\ShowRadar\Data\Radar;
use App\Application\ShowRadar\Data\RadarQuery;
use App\Application\Views\MatterViews;

/** The radar read. The store can be down: that throws. */
final readonly class ReadRadar
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(RadarQuery $query): Radar
    {
        return new Radar($this->views->radar());
    }
}
