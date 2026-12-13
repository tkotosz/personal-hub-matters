<?php

declare(strict_types=1);

namespace App\Application\ShowMatter\Component;

use App\Application\ShowMatter\Data\MatterQuery;
use App\Application\Views\MatterView;
use App\Application\Views\MatterViews;
use App\Domain\NotFound;

/** The matter's page, or none. The store can be down: that throws. */
final readonly class FindMatter
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(MatterQuery $query): MatterView|NotFound
    {
        return $this->views->view($query->id) ?? new NotFound($query->id);
    }
}
