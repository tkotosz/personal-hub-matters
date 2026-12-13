<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Day;
use App\Domain\Frequency;
use App\Domain\InvalidInput;
use App\Domain\Recurrence;
use App\Domain\Weekday;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecurrenceTest extends TestCase
{
    /**
     * @param list<Weekday> $weekdays
     * @param list<string> $expected
     */
    #[DataProvider('rules')]
    public function testTheDaysItFallsOn(
        Frequency $frequency,
        int $interval,
        array $weekdays,
        ?string $until,
        ?int $count,
        string $start,
        string $from,
        string $to,
        array $expected,
    ): void {
        $rule = Recurrence::from($frequency, $interval, $weekdays, $until === null ? null : self::day($until), $count);
        self::assertInstanceOf(Recurrence::class, $rule);

        $days = $rule->between(self::day($start), self::day($from), self::day($to));

        self::assertSame($expected, array_map(static fn (Day $d): string => $d->iso, $days));
    }

    /**
     * @return iterable<string, array{Frequency, int, list<Weekday>, ?string, ?int, string, string,
     * string, list<string>}>
     */
    public static function rules(): iterable
    {
        yield 'every day' => [
            Frequency::Daily,
            1,
            [],
            null,
            null,
            '2026-12-01',
            '2026-12-14',
            '2026-12-16',
            ['2026-12-14', '2026-12-15', '2026-12-16'],
        ];
        yield 'every 3 days, years later' => [
            Frequency::Daily,
            3,
            [],
            null,
            null,
            '2020-01-01',
            '2026-12-14',
            '2026-12-20',
            ['2026-12-16', '2026-12-19'],
        ];
        yield 'every week on its weekday' => [
            Frequency::Weekly,
            1,
            [],
            null,
            null,
            '2026-12-01',
            '2026-12-01',
            '2026-12-20',
            ['2026-12-01', '2026-12-08', '2026-12-15'],
        ];
        yield 'every 2 weeks on tue and thu' => [
            Frequency::Weekly,
            2,
            [Weekday::Tuesday, Weekday::Thursday],
            null,
            null,
            '2026-12-01',
            '2026-12-01',
            '2026-12-31',
            ['2026-12-01', '2026-12-03', '2026-12-15', '2026-12-17', '2026-12-29', '2026-12-31'],
        ];
        yield 'weekdays before the start skipped' => [
            Frequency::Weekly,
            1,
            [Weekday::Monday, Weekday::Friday],
            null,
            null,
            '2026-12-02',
            '2026-12-01',
            '2026-12-08',
            ['2026-12-04', '2026-12-07'],
        ];
        yield 'the 31st, clamped' => [
            Frequency::Monthly,
            1,
            [],
            null,
            null,
            '2026-01-31',
            '2026-01-01',
            '2026-04-30',
            ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'],
        ];
        yield 'every 6 months' => [
            Frequency::Monthly,
            6,
            [],
            null,
            null,
            '2026-06-10',
            '2026-01-01',
            '2027-12-31',
            ['2026-06-10', '2026-12-10', '2027-06-10', '2027-12-10'],
        ];
        yield '29 February in other years' => [
            Frequency::Yearly,
            1,
            [],
            null,
            null,
            '2024-02-29',
            '2025-01-01',
            '2028-12-31',
            ['2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'],
        ];
        yield 'until a day' => [
            Frequency::Daily,
            1,
            [],
            '2026-12-15',
            null,
            '2026-12-13',
            '2026-12-01',
            '2026-12-31',
            ['2026-12-13', '2026-12-14', '2026-12-15'],
        ];
        yield 'a count of times' => [
            Frequency::Weekly,
            1,
            [],
            null,
            2,
            '2026-12-01',
            '2026-12-01',
            '2026-12-31',
            ['2026-12-01', '2026-12-08'],
        ];
        yield 'a count counts from the start' => [
            Frequency::Daily,
            1,
            [],
            null,
            3,
            '2026-12-01',
            '2026-12-03',
            '2026-12-31',
            ['2026-12-03'],
        ];
    }

    public function testTheNextAndTheLatestDays(): void
    {
        $rule = Recurrence::from(Frequency::Monthly, 6);
        self::assertInstanceOf(Recurrence::class, $rule);
        $start = self::day('2026-06-10');

        self::assertSame('2027-06-10', $rule->nextOnOrAfter($start, self::day('2026-12-14'))?->iso);
        self::assertSame('2026-12-10', $rule->nextOnOrAfter($start, self::day('2026-12-10'))?->iso);
        self::assertSame('2026-06-10', $rule->nextOnOrAfter($start, self::day('2020-01-01'))?->iso);
        $before = $rule->before($start, self::day('2027-01-01'), 3);
        self::assertSame(['2026-12-10', '2026-06-10'], array_map(static fn (Day $d): string => $d->iso, $before));
    }

    public function testItsWords(): void
    {
        $weekly = Recurrence::from(Frequency::Weekly, 1, [Weekday::Thursday, Weekday::Tuesday]);
        $monthly = Recurrence::from(Frequency::Monthly, 6, [], self::day('2027-12-31'));
        self::assertInstanceOf(Recurrence::class, $weekly);
        self::assertInstanceOf(Recurrence::class, $monthly);

        self::assertSame('every week on tue and thu', $weekly->text());
        self::assertSame('every 6 months until 2027-12-31', $monthly->text());
    }

    public function testWhatIsRefused(): void
    {
        self::assertInstanceOf(InvalidInput::class, Recurrence::from(Frequency::Daily, 0));
        self::assertInstanceOf(InvalidInput::class, Recurrence::from(Frequency::Monthly, 1, [Weekday::Monday]));
        self::assertInstanceOf(
            InvalidInput::class,
            Recurrence::from(Frequency::Daily, 1, [], self::day('2026-12-31'), 3),
        );
        self::assertInstanceOf(InvalidInput::class, Recurrence::from(Frequency::Daily, 1, [], null, 0));
    }

    private static function day(string $iso): Day
    {
        return Day::from($iso) ?? throw new LogicException("$iso is no day");
    }
}
