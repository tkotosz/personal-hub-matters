<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Day;
use App\Domain\DueReminder;
use App\Domain\FileRef;
use App\Domain\Frequency;
use App\Domain\Item;
use App\Domain\Link;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\Notification;
use App\Domain\Recurrence;
use App\Domain\ReminderStep;
use App\Domain\Tag;
use App\Domain\TimeKind;
use App\Domain\Timing;
use App\Domain\Title;
use App\Domain\Urgency;
use App\Domain\Weekday;
use App\Infrastructure\InMemory\InMemoryMatters;
use App\Infrastructure\Postgres\Connection;
use App\Infrastructure\Postgres\PostgresMatters;
use Closure;
use DateTimeZone;
use LogicException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Pdo\PdoOutbox;
use Turnout\Database\Migrations;

/**
 * A contract test: the same cases for the in-memory matters the application tests use and the
 * PostgreSQL ones the service runs on. PostgreSQL runs when `TEST_DATABASE_URL` is set (`make test`
 * sets it to the service's own database): each case in a schema of its own, dropped after it.
 */
final class MattersTest extends TestCase
{
    private const string A = '01a27107-0000-7000-8000-00000000000a';
    private const string B = '01a27107-0000-7000-8000-00000000000b';

    private static ?PDO $pdo = null;

    /** @return iterable<string, array{Closure(): Matters}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): InMemoryMatters => new InMemoryMatters()];
        yield 'PostgreSQL' => [static fn (): PostgresMatters => self::postgres()];
    }

    protected function tearDown(): void
    {
        if (self::$pdo !== null) {
            self::$pdo->exec('DROP SCHEMA IF EXISTS contract_test CASCADE');
            self::$pdo = null;
        }
    }

    /** @param Closure(): Matters $adapter */
    #[DataProvider('adapters')]
    public function testAMatterIsKeptAsItWas(Closure $adapter): void
    {
        $matters = $adapter();
        $rule = Recurrence::from(Frequency::Weekly, 2, [Weekday::Tuesday, Weekday::Thursday], self::day('2027-06-30'));
        self::assertInstanceOf(Recurrence::class, $rule);
        $timing = Timing::from(TimeKind::At, self::day('2026-12-01'), '07:00', 60, $rule);
        self::assertInstanceOf(Timing::class, $timing);
        $step = ReminderStep::from('PT30M', null);
        self::assertInstanceOf(ReminderStep::class, $step);
        $sport = Tag::from('Sport');
        $pool = Tag::from('Uszoda, bérlet');
        self::assertInstanceOf(Tag::class, $sport);
        self::assertInstanceOf(Tag::class, $pool);
        $matter = self::matter(self::A, 'Swimming', $timing)
            ->tagged([$sport, $pool], self::at('2026-12-13T10:00:00.123456Z'))
            ->withReminders([$step], self::at('2026-12-13T10:00:00.123456Z'))
            ->snoozedUntil(self::day('2026-12-20'), self::at('2026-12-13T10:00:00.123456Z'));

        $matters->save($matter, 'created');

        self::assertEquals($matter, $matters->get(self::A));
        self::assertNull($matters->get(self::B));
        self::assertNull($matters->get('not an id'));
        self::assertSame([self::A], array_map(static fn (Matter $m): string => $m->id, $matters->all()));
    }

    /** @param Closure(): Matters $adapter */
    #[DataProvider('adapters')]
    public function testItemsInOrderAndRemoved(Closure $adapter): void
    {
        $matters = $adapter();
        $matter = self::matter(self::A, 'Plan a bikepacking trip', Timing::none());
        $matters->save($matter, 'created');
        $note = Item::note(
            '01a27107-0000-7000-8000-000000000101',
            self::A,
            null,
            self::at('2026-12-13T10:00:01Z'),
            'Max 70 km a day',
        );
        $link = Item::link(
            '01a27107-0000-7000-8000-000000000102',
            self::A,
            null,
            self::at('2026-12-13T10:00:02Z'),
            'https://ride-notes.example/matra',
            'Mátra',
        );
        $file = Item::file(
            '01a27107-0000-7000-8000-000000000103',
            self::A,
            null,
            self::at('2026-12-13T10:00:03Z'),
            new FileRef('f1', 'matters/' . self::A . '/route.gpx', 'route.gpx', 'application/gpx+xml', 1234),
        );
        self::assertInstanceOf(Item::class, $note);
        self::assertInstanceOf(Item::class, $link);
        self::assertInstanceOf(Item::class, $file);

        $matters->addItem($note, $matter);
        $matters->addItem($link, $matter);
        $matters->addItem($file, $matter);
        $matters->removeItem($link, $matter, self::at('2026-12-13T10:00:04Z'));

        self::assertEquals([$note, $file], $matters->items(self::A));
        self::assertEquals([self::A => [$note, $file], self::B => []], $matters->itemsOf([self::A, self::B]));
        self::assertEquals($file, $matters->item($file->id));
        self::assertNull($matters->item($link->id));
    }

    /** @param Closure(): Matters $adapter */
    #[DataProvider('adapters')]
    public function testLinksAndRemindersOnce(Closure $adapter): void
    {
        $matters = $adapter();
        $matters->save(self::matter(self::A, 'Get the income certificate', Timing::none()), 'created');
        $matters->save(self::matter(self::B, 'Book the bank appointment', Timing::none()), 'created');
        $link = Link::restore(self::A, LinkKind::Blocks, self::B);

        $matters->addLink($link);
        $matters->addLink($link);
        self::assertEquals([$link], $matters->links());
        self::assertTrue($matters->removeLink($link));
        self::assertFalse($matters->removeLink($link));

        $reminder = new DueReminder(
            self::B,
            self::day('2026-12-21'),
            'P7D@09:00',
            new Notification('k', 'Book', 'Due', '/matters/' . self::B, Urgency::Normal),
        );
        self::assertTrue($matters->remind($reminder));
        self::assertFalse($matters->remind($reminder));
        self::assertSame(['2026-12-21|P7D@09:00'], $matters->sentReminders(self::B));
    }

    /** @param Closure(): Matters $adapter */
    #[DataProvider('adapters')]
    public function testDeletedAndPurged(Closure $adapter): void
    {
        $matters = $adapter();
        $deleted = self::matter(self::A, 'Made by mistake', Timing::none())->delete(self::at('2026-11-01T10:00:00Z'));
        self::assertInstanceOf(Matter::class, $deleted);
        $matters->save($deleted, 'deleted');
        $matters->save(self::matter(self::B, 'Kept', Timing::none()), 'created');

        self::assertSame([self::B], array_map(static fn (Matter $m): string => $m->id, $matters->all()));
        self::assertSame([self::A], array_map(static fn (Matter $m): string => $m->id, $matters->deleted()));
        self::assertSame(1, $matters->reindex('r1'));
        self::assertSame(0, $matters->purge(self::at('2026-11-01T09:00:00Z')));
        self::assertSame(1, $matters->purge(self::at('2026-12-01T10:00:00Z')));
        self::assertNull($matters->get(self::A));
    }

    private static function matter(string $id, string $title, Timing $timing): Matter
    {
        $made = Title::from($title);
        if (!$made instanceof Title) {
            throw new LogicException("$title is no title");
        }

        return Matter::open($id, $made, $timing, self::at('2026-12-13T10:00:00.123456Z'));
    }

    private static function day(string $iso): Day
    {
        return Day::from($iso) ?? throw new LogicException("$iso is no day");
    }

    private static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }

    private static function postgres(): PostgresMatters
    {
        $url = getenv('TEST_DATABASE_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('No PostgreSQL: set TEST_DATABASE_URL');
        }
        self::$pdo = Connection::fromUrl($url);
        self::$pdo->exec(
            'DROP SCHEMA IF EXISTS contract_test CASCADE; CREATE SCHEMA contract_test; '
            . 'SET search_path TO contract_test',
        );
        new Migrations(self::$pdo, dirname(__DIR__, 2) . '/migrations')->run();

        return new PostgresMatters(
            self::$pdo,
            new EventRecorder(new PdoOutbox(self::$pdo), 'matters'),
            new DateTimeZone('Europe/Budapest'),
        );
    }
}
