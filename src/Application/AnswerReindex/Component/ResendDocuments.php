<?php

declare(strict_types=1);

namespace App\Application\AnswerReindex\Component;

use App\Application\AnswerReindex\Data\ReindexAsked;
use App\Application\AnswerReindex\Data\Reindexed;
use App\Domain\Matters;

/**
 * Every matter's search document sent again, then `matters.searchReindex.completed`, when the
 * reindex asks for matters (or for every service). The store can be down: that throws.
 */
final readonly class ResendDocuments
{
    public function __construct(private Matters $matters)
    {
    }

    public function __invoke(ReindexAsked $asked): Reindexed
    {
        if ($asked->services !== null && !in_array('matters', $asked->services, true)) {
            return new Reindexed(null);
        }

        return new Reindexed($this->matters->reindex($asked->reindexId));
    }
}
