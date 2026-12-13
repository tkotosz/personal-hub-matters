<?php

declare(strict_types=1);

namespace App\Application\ReopenMatter;

use App\Application\ReopenMatter\Component\ReopenIt;
use App\Application\ReopenMatter\Data\Reopening;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a closed matter opened again (closed by mistake): its outcome line goes. */
final readonly class ReopenMatter
{
    /** @return Pipeline<Reopening, Matter, NotFound|NotAllowed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Reopening::class, 'Reopen matter')
            ->pipe(ReopenIt::class);
    }
}
