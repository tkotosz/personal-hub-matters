<?php

declare(strict_types=1);

namespace App\Application\RemoveItem;

use App\Application\RemoveItem\Component\TakeOutItem;
use App\Application\RemoveItem\Data\ItemRemoval;
use App\Application\RemoveItem\Data\RemovedItem;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: an item taken out of a matter's timeline. */
final readonly class RemoveItem
{
    /** @return Pipeline<ItemRemoval, RemovedItem, NotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ItemRemoval::class, 'Remove item')
            ->pipe(TakeOutItem::class);
    }
}
