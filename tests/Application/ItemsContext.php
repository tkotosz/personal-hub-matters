<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddItem\AddItem;
use App\Application\AddItem\Data\AddedItem;
use App\Application\AddItem\Data\NewItem;
use App\Domain\Item;
use App\Infrastructure\InMemory\InMemoryMatters;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps about a matter's timeline: notes, links and files added to "it". */
final class ItemsContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryMatters $matters,
        private readonly LastResult $last,
    ) {
    }

    #[When('the owner adds the note :text')]
    public function addNote(string $text): void
    {
        $this->add(new NewItem($this->current(), 'NOTE', text: $text));
    }

    #[When('the owner adds the note :text for :day')]
    public function addNoteFor(string $text, string $day): void
    {
        $this->add(new NewItem($this->current(), 'NOTE', $day, text: $text));
    }

    #[When('the owner adds the link :url titled :title')]
    public function addLink(string $url, string $title): void
    {
        $this->add(new NewItem($this->current(), 'LINK', url: $url, title: $title));
    }

    #[When('the owner adds the file :path')]
    public function addFile(string $path): void
    {
        $this->add(new NewItem(
            $this->current(),
            'FILE',
            fileId: '01a27107-0000-7000-8000-000000000001',
            path: $path,
            name: basename($path),
            mediaType: 'application/gpx+xml',
            size: 1234,
        ));
    }

    #[Then('the timeline of :title shows :kinds')]
    public function timelineShows(string $title, string $kinds): void
    {
        Assert::keyExists($this->last->ids, $title);
        $items = array_reverse($this->matters->items($this->last->ids[$title]));
        Assert::same(array_map(static fn (Item $i): string => $i->kind->value, $items), explode(', ', $kinds));
    }

    #[Then('the note belongs to the occurrence :day')]
    public function belongsTo(string $day): void
    {
        Assert::isInstanceOf($this->last->value, AddedItem::class);
        Assert::same($this->last->value->item->occurrence?->iso, $day);
    }

    #[Then('the note belongs to the matter itself')]
    public function belongsToMatter(): void
    {
        Assert::isInstanceOf($this->last->value, AddedItem::class);
        Assert::null($this->last->value->item->occurrence);
    }

    private function add(NewItem $item): void
    {
        $this->last->value = $this->pipelines->run(AddItem::class, $item);
    }

    private function current(): string
    {
        Assert::notNull($this->last->matterId, 'No matter started yet');

        return $this->last->matterId;
    }
}
