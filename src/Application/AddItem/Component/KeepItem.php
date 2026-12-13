<?php

declare(strict_types=1);

namespace App\Application\AddItem\Component;

use App\Application\AddItem\Data\AddedItem;
use App\Application\AddItem\Data\NewItem;
use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Application\Shared\ReadInput;
use App\Domain\Day;
use App\Domain\FileRef;
use App\Domain\Ids;
use App\Domain\InvalidInput;
use App\Domain\Item;
use App\Domain\ItemKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotFound;

/**
 * The item made and kept in the matter's timeline, the matter touched. For a recurring matter it
 * goes to the occurrence given (one of its days), or to the next one (today or ahead; the last
 * one when it has ended). The store can be down: that throws.
 */
final readonly class KeepItem
{
    public function __construct(
        private LoadMatter $load,
        private Matters $matters,
        private Ids $ids,
        private OwnerClock $clock,
    ) {
    }

    public function __invoke(NewItem $new): AddedItem|NotFound|InvalidInput
    {
        $matter = $this->load->existing($new->matterId);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $occurrence = $this->occurrence($matter, $new->occurrence);
        if ($occurrence instanceof InvalidInput) {
            return $occurrence;
        }
        $now = $this->clock->now();
        $id = $this->ids->next();
        $item = match (ItemKind::tryFrom($new->kind)) {
            ItemKind::Note => Item::note($id, $matter->id, $occurrence, $now, $new->text ?? ''),
            ItemKind::Link => Item::link($id, $matter->id, $occurrence, $now, $new->url ?? '', $new->title),
            ItemKind::File => Item::file($id, $matter->id, $occurrence, $now, new FileRef(
                $new->fileId ?? '',
                $new->path ?? '',
                $new->name ?? '',
                $new->mediaType,
                $new->size,
            )),
            null => new InvalidInput('INVALID_ITEM', ['input', 'kind'], 'An item is a NOTE, a LINK or a FILE.'),
        };
        if ($item instanceof InvalidInput) {
            return $item;
        }
        $touched = $matter->touched($now);
        $this->matters->addItem($item, $touched);

        return new AddedItem($item, $touched);
    }

    private function occurrence(Matter $matter, ?string $given): Day|InvalidInput|null
    {
        $timing = $matter->timing;
        $day = ReadInput::day($given, 'occurrence');
        if (!$timing->isRecurring()) {
            return $day === null ? null : new InvalidInput(
                'INVALID_DATE',
                ['input', 'occurrence'],
                'Only a recurring matter has occurrences.',
            );
        }
        if ($day instanceof InvalidInput) {
            return $day;
        }
        if ($day !== null) {
            return $timing->daysBetween($day, $day) === []
                ? new InvalidInput('INVALID_DATE', ['input', 'occurrence'], 'The matter does not fall on that day.')
                : $day;
        }
        $today = $this->clock->today();

        return $timing->nextOnOrAfter($today) ?? $timing->before($today, 1)[0] ?? $timing->day;
    }
}
