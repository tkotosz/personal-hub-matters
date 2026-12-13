<?php

declare(strict_types=1);

namespace App\Application\SnoozeMatter;

use App\Application\SnoozeMatter\Component\SnoozeIt;
use App\Application\SnoozeMatter\Data\Snooze;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a matter's reminders snoozed until a day ("quiet until 17 Jan"), or let go again. */
final readonly class SnoozeMatter
{
    /** @return Pipeline<Snooze, Matter, NotFound|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Snooze::class, 'Snooze matter')
            ->pipe(SnoozeIt::class);
    }
}
