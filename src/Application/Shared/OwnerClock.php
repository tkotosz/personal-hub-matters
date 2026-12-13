<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Day;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/**
 * Now, and the owner's time zone (`MATTERS_TIME_ZONE`, Europe/Budapest by default): matters' days and
 * times are local.
 */
final readonly class OwnerClock
{
    public function __construct(private ClockInterface $clock, public DateTimeZone $zone)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    public function today(): Day
    {
        return Day::ofMoment($this->clock->now(), $this->zone);
    }
}
