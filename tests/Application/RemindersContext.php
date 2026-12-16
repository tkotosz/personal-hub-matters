<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SendReminders\Data\ReminderRound;
use App\Application\SendReminders\Data\RemindersSent;
use App\Application\SendReminders\SendReminders;
use App\Application\SnoozeMatter\Data\Snooze;
use App\Application\SnoozeMatter\SnoozeMatter;
use App\Domain\Matter;
use App\Domain\Notification;
use App\Domain\Urgency;
use App\Infrastructure\InMemory\InMemoryMatters;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps about reminders and notifications: sending what is due, snoozing, what the owner is told. */
final class RemindersContext implements Context
{
    /** how many notifications there were before the last round of reminders */
    private int $before = 0;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryMatters $matters,
        private readonly LastResult $last,
    ) {
    }

    #[Given('the owner snoozed it until :day')]
    public function snoozeIt(string $day): void
    {
        Assert::notNull($this->last->matterId);
        $snoozed = $this->pipelines->run(SnoozeMatter::class, new Snooze($this->last->matterId, $day));
        Assert::isInstanceOf($snoozed, Matter::class);
    }

    #[When('the reminders due are sent')]
    public function send(): void
    {
        $this->before = count($this->matters->notifications);
        $this->last->value = $this->pipelines->run(SendReminders::class, new ReminderRound());
        Assert::isInstanceOf($this->last->value, RemindersSent::class);
    }

    #[Then('the owner is reminded :title: :text')]
    public function isReminded(string $title, string $text): void
    {
        $new = array_slice($this->matters->notifications, $this->before);
        Assert::same(array_map(static fn (Notification $n): string => "$n->title: $n->text", $new), ["$title: $text"]);
    }

    #[Then('it is sent as :urgency')]
    public function sentAs(string $urgency): void
    {
        $last = $this->matters->notifications[array_key_last($this->matters->notifications)] ?? null;
        Assert::notNull($last);
        Assert::same($last->urgency, Urgency::from($urgency));
    }

    #[Then('no reminder is sent')]
    public function noneSent(): void
    {
        Assert::eq($this->last->value, new RemindersSent(0));
        Assert::count($this->matters->notifications, $this->before);
    }

    #[Then('the owner is notified :title')]
    public function isNotified(string $title): void
    {
        $titles = array_map(static fn (Notification $n): string => $n->title, $this->matters->notifications);
        Assert::same($titles, [$title]);
    }
}
