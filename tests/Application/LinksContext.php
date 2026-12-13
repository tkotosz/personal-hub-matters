<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\LinkMatters\Data\LinkRequest;
use App\Application\LinkMatters\LinkMatters;
use App\Application\ShowMatter\Data\MatterQuery;
use App\Application\ShowMatter\ShowMatter;
use App\Application\Views\LinkView;
use App\Application\Views\MatterView;
use App\Domain\Matter;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps about links between matters, and what a matter waits for. */
final class LinksContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $last)
    {
    }

    #[Given(':from blocks :to')]
    public function blocks(string $from, string $to): void
    {
        $this->last->value = $this->pipelines->run(
            LinkMatters::class,
            new LinkRequest($this->id($from), 'BLOCKS', $this->id($to)),
        );
    }

    #[Then(':title waits for :blocker')]
    public function waitsFor(string $title, string $blocker): void
    {
        Assert::same(
            array_map(static fn (Matter $m): string => $m->title->asString(), $this->view($title)->waitsFor),
            $blocker === 'nothing' ? [] : [$blocker],
        );
    }

    #[Then(':title is linked as :kind to :other')]
    public function isLinkedAs(string $title, string $kind, string $other): void
    {
        Assert::same(
            array_map(
                static fn (LinkView $l): string => "$l->kind {$l->other->title->asString()}",
                $this->view($title)->links,
            ),
            ["$kind $other"],
        );
    }

    private function view(string $title): MatterView
    {
        $view = $this->pipelines->run(ShowMatter::class, new MatterQuery($this->id($title)));
        Assert::isInstanceOf($view, MatterView::class);

        return $view;
    }

    private function id(string $title): string
    {
        Assert::keyExists($this->last->ids, $title);

        return $this->last->ids[$title];
    }
}
