<?php

declare(strict_types=1);

namespace App\Application\Views;

use App\Application\Shared\OwnerClock;
use App\Domain\Day;
use App\Domain\Item;
use App\Domain\Link;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\MatterStatus;
use App\Domain\Reminders;
use App\Domain\SearchDocument;
use App\Domain\TimeKind;
use Normalizer;
use RuntimeException;

use function Safe\preg_replace;

/**
 * The matters as the screens and Claude read them, built from the store: a matter's page, the
 * agenda, the radar, and the lists. Everything is read and built here, which suits one person's
 * matters (a few thousand); a store that is down throws.
 */
final readonly class MatterViews
{
    private const int AROUND = 3;

    public function __construct(private Matters $matters, private OwnerClock $clock)
    {
    }

    /** @throws RuntimeException */
    public function view(string $id): ?MatterView
    {
        $matter = $this->matters->get($id);
        if ($matter === null) {
            return null;
        }

        return $this->build([$matter])[0];
    }

    /**
     * The matters at a time from one day to another, day by day (and by time), with the items of
     * each occurrence: one-off events, and every occurrence of the recurring ones. A one-off event
     * whose time is over leaves it by itself, unless the past ones are asked for too.
     *
     * @return list<OccurrenceView>
     * @throws RuntimeException
     */
    public function agenda(Day $from, Day $to, bool $withPast = false): array
    {
        $now = $this->clock->now();
        $zone = $this->clock->zone;
        $matters = array_values(array_filter(
            $this->matters->all(),
            static fn (Matter $m): bool => $m->status === MatterStatus::Open && $m->timing->kind === TimeKind::At
                && ($withPast || !$m->isPast($now, $zone)),
        ));
        $items = $this->matters->itemsOf(array_map(static fn (Matter $m): string => $m->id, $matters));
        $entries = [];
        foreach ($matters as $matter) {
            foreach ($matter->timing->daysBetween($from, $to) as $day) {
                $entries[] = $this->occurrence($matter, $day, $items[$matter->id] ?? []);
            }
        }
        usort(
            $entries,
            static fn (OccurrenceView $a, OccurrenceView $b): int
                => [$a->day->iso, $a->matter->timing->time ?? ''] <=> [$b->day->iso, $b->matter->timing->time ?? ''],
        );

        return $entries;
    }

    /**
     * The open matters with a deadline, the soonest first.
     *
     * @return list<MatterView>
     * @throws RuntimeException
     */
    public function radar(): array
    {
        $matters = array_values(array_filter(
            $this->matters->all(),
            static fn (Matter $m): bool => $m->status === MatterStatus::Open && $m->timing->kind === TimeKind::Deadline,
        ));
        usort(
            $matters,
            static fn (Matter $a, Matter $b): int => [$a->timing->day?->iso, $a->timing->time ?? '23:59']
                <=> [$b->timing->day?->iso, $b->timing->time ?? '23:59'],
        );

        return $this->build($matters);
    }

    /**
     * A page of one of the lists.
     *
     * @param int<1, 100> $first
     * @param int<0, max> $offset
     * @throws RuntimeException
     */
    public function page(MatterList $list, ?string $words, int $first, int $offset): MatterPage
    {
        $now = $this->clock->now();
        $zone = $this->clock->zone;
        $matters = $list === MatterList::Deleted ? $this->matters->deleted() : $this->matters->all();
        $matters = match ($list) {
            MatterList::Shelf => array_filter(
                $matters,
                static fn (Matter $m): bool => $m->status === MatterStatus::Open && $m->timing->kind === TimeKind::None,
            ),
            MatterList::Recent => array_filter(
                $matters,
                static fn (Matter $m): bool => $m->status === MatterStatus::Open && !$m->isPast($now, $zone),
            ),
            MatterList::Found => $this->found($matters, $words ?? ''),
            MatterList::Closed => array_filter(
                $matters,
                static fn (Matter $m): bool => $m->status === MatterStatus::Closed || $m->isPast($now, $zone),
            ),
            MatterList::Deleted => $matters,
        };
        $matters = array_values($matters);
        $order = match ($list) {
            MatterList::Closed => static fn (Matter $m): string => ($m->closedAt
                ?? $m->timing->endsOn($m->timing->day ?? Day::ofMoment($m->touchedAt, $zone), $zone))->format('U.u'),
            MatterList::Deleted => static fn (Matter $m): string => ($m->deletedAt ?? $m->touchedAt)->format('U.u'),
            default => static fn (Matter $m): string => $m->touchedAt->format('U.u'),
        };
        usort($matters, static fn (Matter $a, Matter $b): int => (float) $order($b) <=> (float) $order($a));
        $slice = array_slice($matters, $offset, $first);

        return new MatterPage(
            $slice === [] ? [] : $this->build($slice),
            count($matters) > $offset + $first,
            count($matters),
        );
    }

    /**
     * @param list<Matter> $matters
     * @return list<MatterView>
     */
    private function build(array $matters): array
    {
        $now = $this->clock->now();
        $zone = $this->clock->zone;
        $today = $this->clock->today();
        $items = $this->matters->itemsOf(array_map(static fn (Matter $m): string => $m->id, $matters));
        $links = $this->matters->links();
        $byId = [];
        $views = [];
        foreach ($matters as $matter) {
            $own = $items[$matter->id] ?? [];
            $timing = $matter->timing;
            $occurrences = [];
            if ($timing->isRecurring()) {
                $days = [
                    ...array_reverse($timing->before($today, self::AROUND)),
                    ...array_slice($timing->daysBetween($today, $today->plusDays(800)), 0, self::AROUND),
                ];
                foreach ($days as $day) {
                    $occurrences[] = $this->occurrence($matter, $day, $own);
                }
            }
            $views[] = new MatterView(
                $matter,
                array_reverse($own),
                $this->linkViews($matter, $links, $byId),
                $this->waitsFor($matter, $links, $byId),
                Reminders::next($matter, $now, $zone),
                $matter->isPast($now, $zone),
                $timing->nextOnOrAfter($today),
                $occurrences,
            );
        }

        return $views;
    }

    /** @param list<Item> $items */
    private function occurrence(Matter $matter, Day $day, array $items): OccurrenceView
    {
        return new OccurrenceView(
            $matter,
            $day,
            $matter->timing->yearsOn($day),
            array_values(array_reverse(array_filter(
                $items,
                static fn (Item $i): bool => $i->occurrence !== null && $i->occurrence->equals($day),
            ))),
            count($items),
        );
    }

    /**
     * @param list<Link> $links
     * @param array<string, Matter|null> $byId
     * @return list<LinkView>
     */
    private function linkViews(Matter $matter, array $links, array &$byId): array
    {
        $views = [];
        foreach ($links as $link) {
            if ($link->from === $matter->id) {
                $kind = $link->kind->value;
                $other = $this->matter($link->to, $byId);
            } elseif ($link->to === $matter->id) {
                $kind = match ($link->kind) {
                    LinkKind::Blocks => 'BLOCKED_BY',
                    LinkKind::Before => 'AFTER',
                    LinkKind::PartOf => 'CONTAINS',
                    LinkKind::Related => 'RELATED',
                };
                $other = $this->matter($link->from, $byId);
            } else {
                continue;
            }
            if ($other !== null && $other->deletedAt === null) {
                $views[] = new LinkView($kind, $other);
            }
        }

        return $views;
    }

    /**
     * @param list<Link> $links
     * @param array<string, Matter|null> $byId
     * @return list<Matter>
     */
    private function waitsFor(Matter $matter, array $links, array &$byId): array
    {
        $blockers = [];
        foreach ($links as $link) {
            if ($link->kind === LinkKind::Blocks && $link->to === $matter->id) {
                $blocker = $this->matter($link->from, $byId);
                if ($blocker !== null && $blocker->isOpen()) {
                    $blockers[] = $blocker;
                }
            }
        }

        return $blockers;
    }

    /** @param array<string, Matter|null> $byId */
    private function matter(string $id, array &$byId): ?Matter
    {
        if (!array_key_exists($id, $byId)) {
            $byId[$id] = $this->matters->get($id);
        }

        return $byId[$id];
    }

    /**
     * The matters whose title, items or outcome hold every word (case and accents ignored).
     *
     * @param list<Matter> $matters
     * @return list<Matter>
     */
    private function found(array $matters, string $words): array
    {
        $wanted = array_values(array_filter(
            explode(' ', self::fold($words)),
            static fn (string $w): bool => $w !== '',
        ));
        if ($wanted === []) {
            return [];
        }
        $items = $this->matters->itemsOf(array_map(static fn (Matter $m): string => $m->id, $matters));
        $found = [];
        foreach ($matters as $matter) {
            $text = self::fold(SearchDocument::of($matter, $items[$matter->id] ?? [], $this->clock->zone)->allWords());
            $all = true;
            foreach ($wanted as $word) {
                $all = $all && str_contains($text, $word);
            }
            if ($all) {
                $found[] = $matter;
            }
        }

        return $found;
    }

    private static function fold(string $text): string
    {
        $lower = mb_strtolower($text);
        $decomposed = Normalizer::normalize($lower, Normalizer::FORM_D);
        $plain = preg_replace('/\\p{Mn}+/u', '', is_string($decomposed) ? $decomposed : $lower);

        return preg_replace('/\\s+/u', ' ', $plain);
    }
}
