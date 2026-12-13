<?php

declare(strict_types=1);

namespace App\Application\ShowRadar\Data;

use App\Application\Views\MatterView;

/** The radar: the open matters with a deadline, the soonest first. */
final readonly class Radar
{
    /** @param list<MatterView> $matters */
    public function __construct(public array $matters)
    {
    }
}
