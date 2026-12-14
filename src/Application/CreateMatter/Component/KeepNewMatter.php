<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Component;

use App\Application\CreateMatter\Data\CheckedMatter;
use App\Application\Shared\OwnerClock;
use App\Application\Shared\SpellTags;
use App\Domain\Ids;
use App\Domain\Matter;
use App\Domain\Matters;

/**
 * The matter made, open, its tags spelled as in use, kept and announced (`matters.matter.created`).
 * The store can be down: that throws.
 */
final readonly class KeepNewMatter
{
    public function __construct(
        private Matters $matters,
        private Ids $ids,
        private OwnerClock $clock,
        private SpellTags $spell,
    ) {
    }

    public function __invoke(CheckedMatter $checked): Matter
    {
        $now = $this->clock->now();
        $matter = Matter::open($this->ids->next(), $checked->title, $checked->timing, $now)
            ->tagged($this->spell->asKnown($checked->tags), $now);
        $this->matters->save($matter, 'created');

        return $matter;
    }
}
