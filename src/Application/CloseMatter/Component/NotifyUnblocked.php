<?php

declare(strict_types=1);

namespace App\Application\CloseMatter\Component;

use App\Application\CloseMatter\Data\ClosedMatter;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\Reminders;

/**
 * Every open matter the closed one blocked: the owner notified that it no longer waits for it.
 * The store can be down: that throws.
 */
final readonly class NotifyUnblocked
{
    public function __construct(private Matters $matters)
    {
    }

    public function __invoke(ClosedMatter $closed): Matter
    {
        $blocker = $closed->matter;
        foreach ($this->matters->links() as $link) {
            if ($link->kind !== LinkKind::Blocks || $link->from !== $blocker->id) {
                continue;
            }
            $blocked = $this->matters->get($link->to);
            if ($blocked !== null && $blocked->isOpen()) {
                $this->matters->notify(Reminders::unblocked($blocked, $blocker));
            }
        }

        return $blocker;
    }
}
