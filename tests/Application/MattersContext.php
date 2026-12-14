<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AnswerReindex\AnswerReindex;
use App\Application\AnswerReindex\Data\ReindexAsked;
use App\Application\AnswerReindex\Data\Reindexed;
use App\Application\CloseMatter\CloseMatter;
use App\Application\CloseMatter\Data\Closing;
use App\Application\CreateMatter\CreateMatter;
use App\Application\CreateMatter\Data\NewMatter;
use App\Application\DeleteMatter\Data\Deletion;
use App\Application\DeleteMatter\DeleteMatter;
use App\Application\ListMatters\Data\ListQuery;
use App\Application\ListMatters\ListMatters;
use App\Application\PurgeMatters\Data\PurgeRound;
use App\Application\PurgeMatters\PurgeMatters;
use App\Application\ReopenMatter\Data\Reopening;
use App\Application\ReopenMatter\ReopenMatter;
use App\Application\RestoreMatter\Data\Restoration;
use App\Application\RestoreMatter\RestoreMatter;
use App\Application\Shared\RecurrenceInput;
use App\Application\Shared\TimeInput;
use App\Application\ShowAgenda\Data\Agenda;
use App\Application\ShowAgenda\Data\AgendaQuery;
use App\Application\ShowAgenda\ShowAgenda;
use App\Application\ShowRadar\Data\Radar;
use App\Application\ShowRadar\Data\RadarQuery;
use App\Application\ShowRadar\ShowRadar;
use App\Application\Views\MatterList;
use App\Application\Views\MatterPage;
use App\Application\Views\MatterView;
use App\Application\Views\OccurrenceView;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\MatterStatus;
use App\Domain\NotAllowed;
use App\Infrastructure\InMemory\InMemoryMatters;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps about matters as a whole: starting them, the lists, closing, deleting, search. */
final class MattersContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryMatters $matters,
        private readonly TestClock $clock,
        private readonly LastResult $last,
    ) {
    }

    #[Given('today is :time')]
    #[Given('now is :time')]
    public function nowIs(string $time): void
    {
        Assert::stringNotEmpty($time);
        $this->clock->set($time);
    }

    #[When('the owner starts :title without a time')]
    #[Given('the owner started :title without a time')]
    public function startWithoutATime(string $title): void
    {
        $this->start($title, TimeInput::none());
    }

    #[When('the owner starts :title by :date')]
    #[Given('the owner started :title by :date')]
    public function startByADeadline(string $title, string $date): void
    {
        $this->start($title, new TimeInput('DEADLINE', $date === '' ? null : $date));
    }

    #[When('the owner starts :title by :date every month')]
    public function startARecurringDeadline(string $title, string $date): void
    {
        $this->start($title, new TimeInput('DEADLINE', $date, recurrence: new RecurrenceInput('MONTHLY')));
    }

    #[Given('the owner started :title at :when every week on :days')]
    public function startWeekly(string $title, string $when, string $days): void
    {
        [$date, $time] = self::when($when);
        $this->start(
            $title,
            new TimeInput('AT', $date, $time, recurrence: new RecurrenceInput('WEEKLY', 1, explode(',', $days))),
        );
    }

    #[Given('the owner started :title at :when every month')]
    public function startMonthly(string $title, string $when): void
    {
        [$date, $time] = self::when($when);
        $this->start($title, new TimeInput('AT', $date, $time, recurrence: new RecurrenceInput('MONTHLY')));
    }

    #[Given('the owner started :title at :when every :months months')]
    public function startEveryFewMonths(string $title, string $when, int $months): void
    {
        [$date, $time] = self::when($when);
        $this->start($title, new TimeInput('AT', $date, $time, recurrence: new RecurrenceInput('MONTHLY', $months)));
    }

    #[Given('the owner started the birthday :title on :date born in :year')]
    public function startABirthday(string $title, string $date, int $year): void
    {
        $this->start(
            $title,
            new TimeInput('AT', $date, recurrence: new RecurrenceInput('YEARLY'), firstYear: $year, countStyle: 'AGE'),
        );
    }

    #[Given('the owner started :title at :when for :minutes minutes')]
    public function startAnEvent(string $title, string $when, int $minutes): void
    {
        [$date, $time] = self::when($when);
        $this->start($title, new TimeInput('AT', $date, $time, $minutes));
    }

    #[When('the owner closes it with :outcome')]
    #[Given('the owner closed it with :outcome')]
    public function closeIt(string $outcome): void
    {
        $this->last->value = $this->pipelines->run(CloseMatter::class, new Closing($this->current(), $outcome));
    }

    #[When('the owner closes the matter :title with :outcome')]
    public function close(string $title, string $outcome): void
    {
        $this->last->value = $this->pipelines->run(CloseMatter::class, new Closing($this->id($title), $outcome));
    }

    #[When('the owner reopens it')]
    public function reopenIt(): void
    {
        $this->last->value = $this->pipelines->run(ReopenMatter::class, new Reopening($this->current()));
    }

    #[When('the owner deletes it')]
    #[Given('the owner deleted it')]
    public function deleteIt(): void
    {
        $this->last->value = $this->pipelines->run(DeleteMatter::class, new Deletion($this->current()));
        Assert::isInstanceOf($this->last->value, Matter::class);
    }

    #[When('the owner restores it')]
    public function restoreIt(): void
    {
        $this->last->value = $this->pipelines->run(RestoreMatter::class, new Restoration($this->current()));
        Assert::isInstanceOf($this->last->value, Matter::class);
    }

    #[When('the deleted matters are purged')]
    public function purge(): void
    {
        $this->last->value = $this->pipelines->run(PurgeMatters::class, new PurgeRound());
    }

    #[When('search asks for every document again')]
    public function reindex(): void
    {
        $this->last->value = $this->pipelines->run(AnswerReindex::class, new ReindexAsked('r1', null));
    }

    #[Then('the matter :title is open')]
    public function isOpen(string $title): void
    {
        $matter = $this->matters->get($this->id($title));
        Assert::notNull($matter);
        Assert::same($matter->status, MatterStatus::Open);
        Assert::null($matter->outcome);
    }

    #[Then('the matter :title is closed with :outcome')]
    public function isClosed(string $title, string $outcome): void
    {
        $matter = $this->matters->get($this->id($title));
        Assert::notNull($matter);
        Assert::same($matter->status, MatterStatus::Closed);
        Assert::same($matter->outcome, $outcome);
    }

    #[Then('it is announced as created')]
    public function isAnnouncedAsCreated(): void
    {
        Assert::inArray('matters.matter.created ' . $this->current(), $this->matters->announced);
    }

    #[Then('its search document says :text')]
    public function searchDocumentSays(string $text): void
    {
        $document = $this->matters->searchDocuments[$this->current()] ?? null;
        Assert::notNull($document);
        $words = (is_string($document['title'] ?? null) ? $document['title'] : '') . "\n"
            . (is_string($document['text'] ?? null) ? $document['text'] : '');
        Assert::contains($words, $text);
    }

    #[Then('its search document is gone')]
    public function searchDocumentIsGone(): void
    {
        Assert::true(array_key_exists($this->current(), $this->matters->searchDocuments));
        Assert::null($this->matters->searchDocuments[$this->current()]);
    }

    #[Then('it is on the shelf')]
    public function isOnTheShelf(): void
    {
        Assert::same($this->titles(MatterList::Shelf), [$this->title($this->current())]);
    }

    #[Then('the shelf shows nothing')]
    public function shelfShowsNothing(): void
    {
        Assert::same($this->titles(MatterList::Shelf), []);
    }

    #[Then('the closed list shows :title')]
    public function closedListShows(string $title): void
    {
        Assert::same($this->titles(MatterList::Closed), [$title]);
    }

    #[Then('the matters found by :words are :titles')]
    public function found(string $words, string $titles): void
    {
        Assert::same($this->titles(MatterList::Found, $words), explode(', ', $titles));
    }

    #[Then('the radar shows :title')]
    public function radarShows(string $title): void
    {
        Assert::same($this->radar(), [$title]);
    }

    #[Then('the radar is empty')]
    public function radarShowsNothing(): void
    {
        Assert::same($this->radar(), []);
    }

    #[Then('the agenda from :from to :to shows :title on :days')]
    public function agendaShows(string $from, string $to, string $title, string $days): void
    {
        $entries = array_filter(
            $this->agenda($from, $to),
            static fn (OccurrenceView $o): bool => $o->matter->title->asString() === $title,
        );
        $onDays = array_values(array_map(static fn (OccurrenceView $o): string => $o->day->iso, $entries));
        Assert::same($onDays, explode(', ', $days));
    }

    #[Then('the agenda from :from to :to shows :title turning :years on :day')]
    public function agendaShowsABirthday(string $from, string $to, string $title, int $years, string $day): void
    {
        $entries = $this->agenda($from, $to);
        Assert::count($entries, 1);
        Assert::same($entries[0]->matter->title->asString(), $title);
        Assert::same($entries[0]->day->iso, $day);
        Assert::same($entries[0]->years, $years);
    }

    #[Then('the agenda from :from to :to shows nothing')]
    public function agendaShowsNothing(string $from, string $to): void
    {
        Assert::same($this->agenda($from, $to), []);
    }

    #[Then('it is refused with :code')]
    public function isRefused(string $code): void
    {
        Assert::isInstanceOf($this->last->value, InvalidInput::class);
        Assert::same($this->last->value->code, $code);
    }

    #[Then('it is not allowed with :code')]
    public function isNotAllowed(string $code): void
    {
        Assert::isInstanceOf($this->last->value, NotAllowed::class);
        Assert::same($this->last->value->code, $code);
    }

    #[Then('it is purged')]
    public function isPurged(): void
    {
        Assert::null($this->matters->get($this->current()));
        Assert::inArray('matters.matter.purged ' . $this->current(), $this->matters->announced);
    }

    #[Then('the reindex is answered with :count document')]
    public function reindexIsAnswered(int $count): void
    {
        Assert::eq($this->last->value, new Reindexed($count));
        Assert::inArray('matters.searchReindex.completed r1', $this->matters->announced);
    }

    private function start(string $title, TimeInput $time): void
    {
        $this->last->value = $this->pipelines->run(CreateMatter::class, new NewMatter($title, $time, []));
        if ($this->last->value instanceof Matter) {
            $this->last->matterId = $this->last->value->id;
            $this->last->ids[$title] = $this->last->value->id;
        }
    }

    private function current(): string
    {
        Assert::notNull($this->last->matterId, 'No matter started yet');

        return $this->last->matterId;
    }

    private function id(string $title): string
    {
        Assert::keyExists($this->last->ids, $title);

        return $this->last->ids[$title];
    }

    private function title(string $id): string
    {
        $matter = $this->matters->get($id);
        Assert::notNull($matter);

        return $matter->title->asString();
    }

    /** @return list<string> */
    private function titles(MatterList $list, ?string $words = null): array
    {
        $page = $this->pipelines->run(ListMatters::class, new ListQuery($list, 100, 0, $words));
        Assert::isInstanceOf($page, MatterPage::class);

        return array_map(static fn (MatterView $v): string => $v->matter->title->asString(), $page->matters);
    }

    /** @return list<string> */
    private function radar(): array
    {
        $radar = $this->pipelines->run(ShowRadar::class, new RadarQuery());
        Assert::isInstanceOf($radar, Radar::class);

        return array_map(static fn (MatterView $v): string => $v->matter->title->asString(), $radar->matters);
    }

    /** @return list<OccurrenceView> */
    private function agenda(string $from, string $to): array
    {
        $agenda = $this->pipelines->run(ShowAgenda::class, new AgendaQuery($from, $to));
        Assert::isInstanceOf($agenda, Agenda::class);

        return $agenda->entries;
    }

    /** @return array{string, string|null} the day and the time of `YYYY-MM-DD[ HH:MM]` */
    private static function when(string $when): array
    {
        $parts = explode(' ', $when);

        return [$parts[0], $parts[1] ?? null];
    }
}
