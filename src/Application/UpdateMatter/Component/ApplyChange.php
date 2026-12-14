<?php

declare(strict_types=1);

namespace App\Application\UpdateMatter\Component;

use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Application\Shared\ReadInput;
use App\Application\Shared\SpellTags;
use App\Application\UpdateMatter\Data\MatterChange;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\MatterStatus;
use App\Domain\NotFound;
use App\Domain\Tag;
use App\Domain\Title;

/** The change checked and made, the matter kept and announced (`updated`). The store can be down: that throws. */
final readonly class ApplyChange
{
    public function __construct(
        private LoadMatter $load,
        private Matters $matters,
        private OwnerClock $clock,
        private SpellTags $spell,
    ) {
    }

    public function __invoke(MatterChange $change): Matter|NotFound|InvalidInput
    {
        $matter = $this->load->existing($change->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $now = $this->clock->now();
        if ($change->title !== null) {
            $title = Title::from($change->title);
            if ($title instanceof InvalidInput) {
                return $title;
            }
            $matter = $matter->retitled($title, $now);
        }
        if ($change->time !== null) {
            $timing = ReadInput::timing($change->time);
            if ($timing instanceof InvalidInput) {
                return $timing;
            }
            if ($timing->isRecurring() && $matter->status === MatterStatus::Closed) {
                return new InvalidInput('INVALID_TIME', ['input', 'time'], 'A closed matter cannot become recurring.');
            }
            $matter = $matter->retimed($timing, $now);
        }
        if ($change->defaultReminders) {
            $matter = $matter->withReminders(null, $now);
        } elseif ($change->reminders !== null) {
            $steps = ReadInput::reminders($change->reminders);
            if ($steps instanceof InvalidInput) {
                return $steps;
            }
            $matter = $matter->withReminders($steps, $now);
        }
        if ($change->tags !== null) {
            $tags = Tag::listFrom($change->tags);
            if ($tags instanceof InvalidInput) {
                return $tags;
            }
            $matter = $matter->tagged($this->spell->asKnown($tags, $matter->id), $now);
        }
        $this->matters->save($matter, 'updated');

        return $matter;
    }
}
