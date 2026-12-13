<?php

declare(strict_types=1);

namespace App\Application\LinkMatters;

use App\Application\LinkMatters\Component\KeepLink;
use App\Application\LinkMatters\Data\LinkRequest;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: two matters linked (one blocks, comes before, is part of, or is related to the other). */
final readonly class LinkMatters
{
    /** @return Pipeline<LinkRequest, Matter, NotFound|NotAllowed|InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(LinkRequest::class, 'Link matters')
            ->pipe(KeepLink::class);
    }
}
