<?php

declare(strict_types=1);

namespace App\Application\ShowAgenda;

use App\Application\ShowAgenda\Component\ReadAgenda;
use App\Application\ShowAgenda\Data\Agenda;
use App\Application\ShowAgenda\Data\AgendaQuery;
use App\Domain\InvalidInput;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the agenda, the matters at a time day by day. */
final readonly class ShowAgenda
{
    /** @return Pipeline<AgendaQuery, Agenda, InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(AgendaQuery::class, 'Show agenda')
            ->pipe(ReadAgenda::class);
    }
}
