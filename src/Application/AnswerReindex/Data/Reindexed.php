<?php

declare(strict_types=1);

namespace App\Application\AnswerReindex\Data;

/** The result: how many search documents were sent again; null when the reindex was not for matters. */
final readonly class Reindexed
{
    public function __construct(public ?int $count)
    {
    }
}
