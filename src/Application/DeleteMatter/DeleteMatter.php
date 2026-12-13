<?php

declare(strict_types=1);

namespace App\Application\DeleteMatter;

use App\Application\DeleteMatter\Component\DeleteIt;
use App\Application\DeleteMatter\Data\Deletion;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a matter deleted: gone from every list, restorable for 30 days, then purged. */
final readonly class DeleteMatter
{
    /** @return Pipeline<Deletion, Matter, NotFound|NotAllowed|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Deletion::class, 'Delete matter')
            ->pipe(DeleteIt::class);
    }
}
