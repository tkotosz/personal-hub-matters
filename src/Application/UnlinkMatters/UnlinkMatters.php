<?php

declare(strict_types=1);

namespace App\Application\UnlinkMatters;

use App\Application\LinkMatters\Data\LinkRequest;
use App\Application\UnlinkMatters\Component\DropLink;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a link between two matters removed. */
final readonly class UnlinkMatters
{
    /** @return Pipeline<LinkRequest, Matter, NotFound|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(LinkRequest::class, 'Unlink matters')
            ->pipe(DropLink::class);
    }
}
