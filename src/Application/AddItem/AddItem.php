<?php

declare(strict_types=1);

namespace App\Application\AddItem;

use App\Application\AddItem\Component\KeepItem;
use App\Application\AddItem\Data\AddedItem;
use App\Application\AddItem\Data\NewItem;
use App\Domain\InvalidInput;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a note, a link or a file added to a matter's timeline (or an occurrence's). */
final readonly class AddItem
{
    /** @return Pipeline<NewItem, AddedItem, NotFound|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NewItem::class, 'Add item')
            ->pipe(KeepItem::class);
    }
}
