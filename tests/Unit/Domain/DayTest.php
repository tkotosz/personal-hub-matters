<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Day;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;

final class DayTest extends TestCase
{
    public function testOnlyRealDaysAreDays(): void
    {
        self::assertSame('2028-02-29', Day::from('2028-02-29')?->iso);
        self::assertNull(Day::from('2026-02-29'));
        self::assertNull(Day::from('14.12.2026'));
        self::assertNull(Day::from('2026-12-14 '));
        self::assertNull(Day::from(''));
    }

    public function testDaysPastAMonthsEndAreItsLastDay(): void
    {
        self::assertSame('2026-02-28', Day::of(2026, 2, 31)->iso);
        self::assertSame('2027-01-31', Day::of(2026, 13, 31)->iso);
        self::assertSame('2025-12-01', Day::of(2026, 0, 1)->iso);
    }

    public function testCountingDays(): void
    {
        $day = Day::of(2026, 12, 14);

        self::assertSame('2027-01-03', $day->plusDays(20)->iso);
        self::assertSame('2026-11-24', $day->plusDays(-20)->iso);
        self::assertSame(7, $day->daysUntil(Day::of(2026, 12, 21)));
        self::assertSame(1, $day->weekday());
    }

    public function testADayInATimeZone(): void
    {
        $zone = new DateTimeZone('Europe/Budapest');

        self::assertSame('2026-12-15', Day::ofMoment(new DateTimeImmutable('2026-12-14T23:30:00Z'), $zone)->iso);
        self::assertSame(
            '2026-12-14T08:00:00+00:00',
            Day::of(2026, 12, 14)->at('09:00', $zone)->setTimezone(new DateTimeZone('UTC'))->format('c'),
        );
    }
}
