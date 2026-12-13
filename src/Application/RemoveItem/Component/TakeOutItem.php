<?php

declare(strict_types=1);

namespace App\Application\RemoveItem\Component;

use App\Application\RemoveItem\Data\ItemRemoval;
use App\Application\RemoveItem\Data\RemovedItem;
use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Domain\Matters;
use App\Domain\NotFound;

/** The item taken out of its matter's timeline, the matter touched. The store can be down: that throws. */
final readonly class TakeOutItem
{
    public function __construct(private LoadMatter $load, private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(ItemRemoval $removal): RemovedItem|NotFound
    {
        $item = $this->matters->item($removal->itemId);
        if ($item === null) {
            return new NotFound($removal->itemId, 'No such item');
        }
        $matter = $this->load->existing($item->matterId);
        if ($matter instanceof NotFound) {
            return new NotFound($removal->itemId, 'No such item');
        }
        $now = $this->clock->now();
        $touched = $matter->touched($now);
        $this->matters->removeItem($item, $touched, $now);

        return new RemovedItem($item->id, $touched);
    }
}
