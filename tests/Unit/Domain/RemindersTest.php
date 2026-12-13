<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Day;
use App\Domain\Matter;
use App\Domain\Reminders;
use App\Domain\ReminderStep;
use App\Domain\TimeKind;
use App\Domain\Timing;
use App\Domain\Title;
use DateTimeImmutable as NativeDateTimeImmutable;
use DateTimeZone;
use LogicException;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;

final class RemindersTest extends TestCase
{
    public function testADeadlinesNextReminder(): void
    {
        $matter = self::deadline('2026-12-21');

        self::assertSame(
            '2026-12-18 09:00',
            self::local(Reminders::next($matter, self::at('2026-12-14 09:00'), self::zone())),
        );
        self::assertSame(
            '2026-12-21 13:00',
            self::local(Reminders::next($matter, self::at('2026-12-21 10:00'), self::zone())),
        );
        self::assertSame(
            '2026-12-23 09:00',
            self::local(Reminders::next($matter, self::at('2026-12-22 10:00'), self::zone())),
        );
    }

    public function testAReminderMissedByMoreThanADayIsSkipped(): void
    {
        $matter = self::deadline('2026-12-21');

        $late = Reminders::due($matter, self::at('2026-12-15 09:01'), self::zone(), []);
        $inTime = Reminders::due($matter, self::at('2026-12-14 20:00'), self::zone(), []);
        self::assertSame([], array_map(static fn ($r): string => $r->step, $late));
        self::assertSame(['P7D@09:00'], array_map(static fn ($r): string => $r->step, $inTime));
        self::assertSame(
            [],
            Reminders::due($matter, self::at('2026-12-14 20:00'), self::zone(), ['2026-12-21|P7D@09:00']),
        );
    }

    public function testStepsAreChecked(): void
    {
        self::assertInstanceOf(ReminderStep::class, ReminderStep::from('P1DT2H', null));
        self::assertNotInstanceOf(ReminderStep::class, ReminderStep::from('PT1H', '09:00'));
        self::assertNotInstanceOf(ReminderStep::class, ReminderStep::from('1 day', null));
        self::assertNotInstanceOf(ReminderStep::class, ReminderStep::from('P', null));
        self::assertNotInstanceOf(ReminderStep::class, ReminderStep::from('P3D', '9:00'));
    }

    private static function deadline(string $day): Matter
    {
        $title = Title::from('Book the bank appointment');
        $timing = Timing::from(TimeKind::Deadline, Day::from($day));
        if (!$title instanceof Title || !$timing instanceof Timing) {
            throw new LogicException('No matter');
        }

        return Matter::open('01a27107-0000-7000-8000-000000000001', $title, $timing, self::at('2026-12-01 10:00'));
    }

    private static function zone(): DateTimeZone
    {
        return new DateTimeZone('Europe/Budapest');
    }

    private static function at(string $local): DateTimeImmutable
    {
        return new DateTimeImmutable($local, self::zone());
    }

    private static function local(?NativeDateTimeImmutable $moment): ?string
    {
        return $moment?->setTimezone(self::zone())->format('Y-m-d H:i');
    }
}
