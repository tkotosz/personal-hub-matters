<?php

declare(strict_types=1);

namespace App\Application\ShowAgenda\Data;

use App\Application\Views\OccurrenceView;

/** The agenda: the matters at a time, day by day. */
final readonly class Agenda
{
    /** @param list<OccurrenceView> $entries */
    public function __construct(public array $entries)
    {
    }
}
