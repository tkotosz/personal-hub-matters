<?php

declare(strict_types=1);

namespace App\Application\ReopenMatter\Component;

use App\Application\ReopenMatter\Data\Reopening;
use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotAllowed;
use App\Domain\NotFound;

/**
 * A closed matter opened again (closed by mistake): its outcome line goes. Kept and announced
 * (`reopened`). The store can be down: that throws.
 */
final readonly class ReopenIt
{
    public function __construct(private LoadMatter $load, private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(Reopening $command): Matter|NotFound|NotAllowed
    {
        $matter = $this->load->existing($command->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $changed = $matter->reopen($this->clock->now());
        if ($changed instanceof Matter) {
            $this->matters->save($changed, 'reopened');
        }

        return $changed;
    }
}
