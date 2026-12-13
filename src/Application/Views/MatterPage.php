<?php

declare(strict_types=1);

namespace App\Application\Views;

/** A page of matters: the matters, whether more follow, how many there are in all. */
final readonly class MatterPage
{
    /** @param list<MatterView> $matters */
    public function __construct(public array $matters, public bool $hasNextPage, public int $totalCount)
    {
    }
}
