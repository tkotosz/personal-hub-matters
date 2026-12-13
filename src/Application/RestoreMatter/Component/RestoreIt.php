<?php

declare(strict_types=1);

namespace App\Application\RestoreMatter\Component;

use App\Application\RestoreMatter\Data\Restoration;
use App\Application\Shared\LoadMatter;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotAllowed;
use App\Domain\NotFound;

/** A deleted matter back where it was. Kept and announced (`restored`). The store can be down: that throws. */
final readonly class RestoreIt
{
    public function __construct(private LoadMatter $load, private Matters $matters)
    {
    }

    public function __invoke(Restoration $command): Matter|NotFound|NotAllowed
    {
        $matter = $this->load->deleted($command->id);
        if ($matter instanceof NotFound) {
            return $matter;
        }
        $changed = $matter->restore();
        if ($changed instanceof Matter) {
            $this->matters->save($changed, 'restored');
        }

        return $changed;
    }
}
