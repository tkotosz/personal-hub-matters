<?php

declare(strict_types=1);

namespace App\Application\DeleteMatter\Component;

use App\Application\DeleteMatter\Data\Deletion;
use App\Application\Shared\LoadMatter;
use App\Application\Shared\OwnerClock;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotAllowed;
use App\Domain\NotFound;

/**
 * A matter deleted: gone from every list, restorable for 30 days, then purged. Kept and announced
 * (`deleted`). The store can be down: that throws.
 */
final readonly class DeleteIt
{
    public function __construct(private LoadMatter $load, private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(Deletion $command): Matter|NotFound|NotAllowed
    {
        $matter = $this->load->existing($command->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $changed = $matter->delete($this->clock->now());
        if ($changed instanceof Matter) {
            $this->matters->save($changed, 'deleted');
        }

        return $changed;
    }
}
