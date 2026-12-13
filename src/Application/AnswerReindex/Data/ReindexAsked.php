<?php

declare(strict_types=1);

namespace App\Application\AnswerReindex\Data;

/** The command, from `search.reindex.requested`: which reindex, and the services asked (null: all). */
final readonly class ReindexAsked
{
    /** @param list<string>|null $services */
    public function __construct(public string $reindexId, public ?array $services)
    {
    }
}
