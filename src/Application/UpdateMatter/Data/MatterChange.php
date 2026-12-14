<?php

declare(strict_types=1);

namespace App\Application\UpdateMatter\Data;

use App\Application\Shared\ReminderInput;
use App\Application\Shared\TimeInput;

/**
 * The command: what changes in a matter (null: stays). `reminders` replaces its reminder steps
 * (an empty list: none); `defaultReminders` goes back to its kind's defaults; `tags` replaces its
 * tags (an empty list: none).
 */
final readonly class MatterChange
{
    /**
     * @param list<ReminderInput>|null $reminders
     * @param list<string>|null $tags
     */
    public function __construct(
        public string $id,
        public ?string $title = null,
        public ?TimeInput $time = null,
        public ?array $reminders = null,
        public bool $defaultReminders = false,
        public ?array $tags = null,
    ) {
    }
}
