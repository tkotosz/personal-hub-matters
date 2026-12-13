<?php

declare(strict_types=1);

namespace App\Application\SnoozeMatter\Component;

use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Application\Shared\ReadInput;
use App\Application\SnoozeMatter\Data\Snooze;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotFound;

/** The matter's reminders held until the day (or let go again), kept and announced (`updated`). */
final readonly class SnoozeIt
{
    public function __construct(private LoadMatter $load, private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(Snooze $snooze): Matter|NotFound|InvalidInput
    {
        $until = ReadInput::day($snooze->until, 'until');
        if ($until instanceof InvalidInput) {
            return $until;
        }
        $matter = $this->load->existing($snooze->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $snoozed = $matter->snoozedUntil($until, $this->clock->now());
        $this->matters->save($snoozed, 'updated');

        return $snoozed;
    }
}
