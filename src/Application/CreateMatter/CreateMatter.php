<?php

declare(strict_types=1);

namespace App\Application\CreateMatter;

use App\Application\CreateMatter\Component\CheckNewMatter;
use App\Application\CreateMatter\Component\KeepNewMatter;
use App\Application\CreateMatter\Data\NewMatter;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a new matter, its title and time checked, kept open and announced. */
final readonly class CreateMatter
{
    /** @return Pipeline<NewMatter, Matter, InvalidInput|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(NewMatter::class, 'Create matter')
            ->pipe(CheckNewMatter::class)
            ->pipe(KeepNewMatter::class);
    }
}
