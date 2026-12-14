<?php

declare(strict_types=1);

namespace App\Application\UpdateMatter;

use App\Application\UpdateMatter\Component\ApplyChange;
use App\Application\UpdateMatter\Data\MatterChange;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a matter's title, time, reminders or tags changed. */
final readonly class UpdateMatter
{
    /** @return Pipeline<MatterChange, Matter, NotFound|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MatterChange::class, 'Update matter')
            ->pipe(ApplyChange::class);
    }
}
