<?php

declare(strict_types=1);

namespace App\Application\ListMatters\Data;

use App\Application\Views\MatterList;

/** The query: a page of one list (the shelf, recent, found by words or a tag, closed, deleted). */
final readonly class ListQuery
{
    /**
     * @param int<1, 100> $first
     * @param int<0, max> $offset
     */
    public function __construct(
        public MatterList $list,
        public int $first,
        public int $offset = 0,
        public ?string $words = null,
        public ?string $tag = null,
    ) {
    }
}
