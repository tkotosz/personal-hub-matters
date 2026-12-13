<?php

declare(strict_types=1);

namespace App\Application\CloseMatter;

use App\Application\CloseMatter\Component\CloseIt;
use App\Application\CloseMatter\Component\NotifyUnblocked;
use App\Application\CloseMatter\Data\Closing;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * The use case: a matter closed with an outcome line (a recurring one never closes), and the
 * owner told about every open matter that waited for it.
 */
final readonly class CloseMatter
{
    /** @return Pipeline<Closing, Matter, NotFound|NotAllowed|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Closing::class, 'Close matter')
            ->pipe(CloseIt::class)
            ->pipe(NotifyUnblocked::class);
    }
}
