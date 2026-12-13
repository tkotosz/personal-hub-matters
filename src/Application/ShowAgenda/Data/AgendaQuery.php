<?php

declare(strict_types=1);

namespace App\Application\ShowAgenda\Data;

/**
 * The query: the matters at a time from one day to another (`YYYY-MM-DD`, both included, at most
 * 366 days); one-off events that are over only when `withPast`.
 */
final readonly class AgendaQuery
{
    public function __construct(public string $from, public string $to, public bool $withPast = false)
    {
    }
}
