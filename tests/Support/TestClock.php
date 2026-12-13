<?php

declare(strict_types=1);

namespace App\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Safe\DateTimeImmutable as SafeDateTimeImmutable;

/** A clock the tests set: it stays where it was put (`set()`), 2026-12-14 09:00 in Budapest at first. */
final class TestClock implements ClockInterface
{
    private DateTimeImmutable $now;

    public function __construct()
    {
        $this->now = new SafeDateTimeImmutable('2026-12-14 09:00', new DateTimeZone('Europe/Budapest'));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    /** @param non-empty-string $localTime `YYYY-MM-DD HH:MM` in Budapest */
    public function set(string $localTime): void
    {
        $this->now = new SafeDateTimeImmutable($localTime, new DateTimeZone('Europe/Budapest'));
    }
}
