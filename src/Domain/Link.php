<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A link between two matters, from the first one's side: `from` blocks / comes before / is part of /
 * is related to `to`.
 */
final readonly class Link
{
    private function __construct(public string $from, public LinkKind $kind, public string $to)
    {
    }

    /**
     * The link, or why it cannot be: a matter does not link to itself, and ordered kinds (blocks,
     * before, part of) do not go round in a circle. A related link is kept one way (the lower id
     * first), so the same link both ways is one.
     *
     * @param list<Link> $existing every link there is
     */
    public static function between(string $from, LinkKind $kind, string $to, array $existing): self|NotAllowed
    {
        if ($from === $to) {
            return new NotAllowed('LINK_TO_ITSELF', 'A matter cannot be linked to itself.');
        }
        if ($kind === LinkKind::Related) {
            return strcmp($from, $to) < 0 ? new self($from, $kind, $to) : new self($to, $kind, $from);
        }
        if (self::reaches($to, $from, $kind, $existing)) {
            return new NotAllowed('LINK_CYCLE', 'That link would go round in a circle.');
        }

        return new self($from, $kind, $to);
    }

    /** The link as kept (a store reading it back). */
    public static function restore(string $from, LinkKind $kind, string $to): self
    {
        return new self($from, $kind, $to);
    }

    public function equals(self $other): bool
    {
        return $this->from === $other->from && $this->kind === $other->kind && $this->to === $other->to;
    }

    /** @param list<Link> $links */
    private static function reaches(string $start, string $goal, LinkKind $kind, array $links): bool
    {
        $next = [];
        foreach ($links as $link) {
            if ($link->kind === $kind) {
                $next[$link->from][] = $link->to;
            }
        }
        $seen = [];
        $queue = [$start];
        while ($queue !== []) {
            $id = array_shift($queue);
            if ($id === $goal) {
                return true;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach ($next[$id] ?? [] as $to) {
                $queue[] = $to;
            }
        }

        return false;
    }
}
