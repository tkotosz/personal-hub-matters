<?php

declare(strict_types=1);

namespace App\Application\RestoreMatter;

use App\Application\RestoreMatter\Component\RestoreIt;
use App\Application\RestoreMatter\Data\Restoration;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a deleted matter back where it was. */
final readonly class RestoreMatter
{
    /** @return Pipeline<Restoration, Matter, NotFound|NotAllowed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Restoration::class, 'Restore matter')
            ->pipe(RestoreIt::class);
    }
}
