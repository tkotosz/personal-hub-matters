<?php

declare(strict_types=1);

namespace App\Application\CloseMatter\Component;

use App\Application\CloseMatter\Data\ClosedMatter;
use App\Application\CloseMatter\Data\Closing;
use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use App\Domain\Outcome;

/** The matter closed with its outcome line, kept and announced (`closed`). The store can be down: that throws. */
final readonly class CloseIt
{
    public function __construct(private LoadMatter $load, private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(Closing $closing): ClosedMatter|NotFound|NotAllowed|InvalidInput
    {
        $outcome = Outcome::from($closing->outcome);
        if ($outcome instanceof InvalidInput) {
            return $outcome;
        }
        $matter = $this->load->existing($closing->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $closed = $matter->close($outcome, $this->clock->now());
        if (!$closed instanceof Matter) {
            return $closed;
        }
        $this->matters->save($closed, 'closed');

        return new ClosedMatter($closed);
    }
}
