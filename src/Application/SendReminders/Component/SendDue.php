<?php

declare(strict_types=1);

namespace App\Application\SendReminders\Component;

use App\Application\SendReminders\Data\ReminderRound;
use App\Application\SendReminders\Data\RemindersSent;
use App\Application\Shared\OwnerClock;
use App\Domain\Matters;
use App\Domain\Reminders;

/**
 * Every open matter's reminders due now sent, each once (`matters.notification.requested`
 * through the notifier). The store can be down: that throws.
 */
final readonly class SendDue
{
    public function __construct(private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(ReminderRound $round): RemindersSent
    {
        $now = $this->clock->now();
        $count = 0;
        foreach ($this->matters->all() as $matter) {
            if (!$matter->isOpen() || $matter->timing->day === null) {
                continue;
            }
            $due = Reminders::due($matter, $now, $this->clock->zone, $this->matters->sentReminders($matter->id));
            foreach ($due as $reminder) {
                $count += $this->matters->remind($reminder) ? 1 : 0;
            }
        }

        return new RemindersSent($count);
    }
}
