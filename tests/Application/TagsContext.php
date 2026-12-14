<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\CreateMatter\CreateMatter;
use App\Application\CreateMatter\Data\NewMatter;
use App\Application\ListMatters\Data\ListQuery;
use App\Application\ListMatters\ListMatters;
use App\Application\ListTags\Data\Tags;
use App\Application\ListTags\Data\TagsQuery;
use App\Application\ListTags\ListTags;
use App\Application\Shared\TimeInput;
use App\Application\UpdateMatter\Data\MatterChange;
use App\Application\UpdateMatter\UpdateMatter;
use App\Application\Views\MatterList;
use App\Application\Views\MatterPage;
use App\Application\Views\MatterView;
use App\Application\Views\TagCount;
use App\Domain\Matter;
use App\Domain\Tag;
use App\Infrastructure\InMemory\InMemoryMatters;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps about tags: giving matters tags, finding them by a tag, the tags in use. */
final class TagsContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryMatters $matters,
        private readonly LastResult $last,
    ) {
    }

    #[When('the owner starts :title without a time, tagged :tags')]
    #[Given('the owner started :title without a time, tagged :tags')]
    public function startTagged(string $title, string $tags): void
    {
        $this->last->value = $this->pipelines->run(
            CreateMatter::class,
            new NewMatter($title, TimeInput::none(), self::list($tags)),
        );
        if ($this->last->value instanceof Matter) {
            $this->last->matterId = $this->last->value->id;
            $this->last->ids[$title] = $this->last->value->id;
        }
    }

    #[When('the owner tags it :tags')]
    public function tagIt(string $tags): void
    {
        $this->retag(self::list($tags));
    }

    #[When('the owner takes its tags off')]
    public function untagIt(): void
    {
        $this->retag([]);
    }

    #[Then('its tags are :tags')]
    public function tagsAre(string $tags): void
    {
        Assert::same($this->tags(), self::list($tags));
    }

    #[Then('it has no tags')]
    public function hasNoTags(): void
    {
        Assert::same($this->tags(), []);
    }

    #[Then('the matters tagged :tag are :titles')]
    public function tagged(string $tag, string $titles): void
    {
        Assert::same($this->found(null, $tag), explode(', ', $titles));
    }

    #[Then('the matters found by :words tagged :tag are :titles')]
    public function foundAndTagged(string $words, string $tag, string $titles): void
    {
        Assert::same($this->found($words, $tag), explode(', ', $titles));
    }

    #[Then('nothing is tagged :tag')]
    public function nothingTagged(string $tag): void
    {
        Assert::same($this->found(null, $tag), []);
    }

    #[Then('the tags in use are :counts')]
    public function tagsInUse(string $counts): void
    {
        $tags = $this->pipelines->run(ListTags::class, new TagsQuery());
        Assert::isInstanceOf($tags, Tags::class);
        Assert::same(
            implode(', ', array_map(static fn (TagCount $t): string => "$t->name $t->count", $tags->tags)),
            $counts,
        );
    }

    /** @param list<string> $tags */
    private function retag(array $tags): void
    {
        Assert::notNull($this->last->matterId, 'No matter started yet');
        $this->last->value = $this->pipelines->run(
            UpdateMatter::class,
            new MatterChange($this->last->matterId, tags: $tags),
        );
    }

    /** @return list<string> */
    private function tags(): array
    {
        Assert::notNull($this->last->matterId, 'No matter started yet');
        $matter = $this->matters->get($this->last->matterId);
        Assert::notNull($matter);

        return array_map(static fn (Tag $t): string => $t->asString(), $matter->tags);
    }

    /** @return list<string> */
    private function found(?string $words, string $tag): array
    {
        $page = $this->pipelines->run(ListMatters::class, new ListQuery(MatterList::Found, 100, 0, $words, $tag));
        Assert::isInstanceOf($page, MatterPage::class);

        return array_map(static fn (MatterView $v): string => $v->matter->title->asString(), $page->matters);
    }

    /** @return list<string> */
    private static function list(string $tags): array
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', $tags)),
            static fn (string $t): bool => $t !== '',
        ));
    }
}
