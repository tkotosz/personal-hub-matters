<?php

declare(strict_types=1);

namespace App\Application\ListTags;

use App\Application\ListTags\Component\CountTags;
use App\Application\ListTags\Data\Tags;
use App\Application\ListTags\Data\TagsQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the tags in use, with how many matters have each. */
final readonly class ListTags
{
    /** @return Pipeline<TagsQuery, Tags, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(TagsQuery::class, 'List tags')
            ->pipe(CountTags::class);
    }
}
