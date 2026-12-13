<?php

declare(strict_types=1);

namespace App\Application\ShowAgenda\Component;

use App\Application\ShowAgenda\Data\Agenda;
use App\Application\ShowAgenda\Data\AgendaQuery;
use App\Application\Views\MatterViews;
use App\Domain\Day;
use App\Domain\InvalidInput;

/** The days checked, the agenda read. The store can be down: that throws. */
final readonly class ReadAgenda
{
    public function __construct(private MatterViews $views)
    {
    }

    public function __invoke(AgendaQuery $query): Agenda|InvalidInput
    {
        $from = Day::from($query->from);
        $to = Day::from($query->to);
        if ($from === null || $to === null || $to->isBefore($from) || $from->daysUntil($to) > 366) {
            return new InvalidInput(
                'INVALID_DATE',
                ['from'],
                'from and to are days (YYYY-MM-DD), to not before from, at most 366 days apart.',
            );
        }

        return new Agenda($this->views->agenda($from, $to, $query->withPast));
    }
}
