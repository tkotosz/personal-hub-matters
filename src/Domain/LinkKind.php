<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * How two matters are linked, from the first one's side: it blocks the second, comes before it,
 * is part of it, or is related to it. The other side reads the opposite (blocked by, after,
 * contains, related).
 */
enum LinkKind: string
{
    case Blocks = 'BLOCKS';
    case Before = 'BEFORE';
    case PartOf = 'PART_OF';
    case Related = 'RELATED';

    /** Whether links of this kind may not go round in a circle (A blocks B blocks A). */
    public function isOrdered(): bool
    {
        return $this !== self::Related;
    }
}
