<?php

declare(strict_types=1);

namespace App\Application\AnswerReindex;

use App\Application\AnswerReindex\Component\ResendDocuments;
use App\Application\AnswerReindex\Data\ReindexAsked;
use App\Application\AnswerReindex\Data\Reindexed;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case behind `search.reindex.requested`: the matters' search documents sent again. */
final readonly class AnswerReindex
{
    /** @return Pipeline<ReindexAsked, Reindexed, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ReindexAsked::class, 'Answer reindex')
            ->pipe(ResendDocuments::class);
    }
}
