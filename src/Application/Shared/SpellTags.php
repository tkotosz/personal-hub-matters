<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\Tag;

/**
 * Tags spelled as the other matters already spell them: "contract" given where "Contract" is in
 * use becomes "Contract", so a tag is one tag everywhere. The store can be down: that throws.
 */
final readonly class SpellTags
{
    public function __construct(private Matters $matters)
    {
    }

    /**
     * @param list<Tag> $tags
     * @param string|null $matterId the matter they are for (its own tags do not count)
     * @return list<Tag>
     */
    public function asKnown(array $tags, ?string $matterId = null): array
    {
        if ($tags === []) {
            return [];
        }
        $known = [];
        foreach ($this->matters->all() as $matter) {
            if ($matter->id === $matterId) {
                continue;
            }
            foreach ($matter->tags as $tag) {
                $known[$tag->key()] ??= $tag;
            }
        }

        return array_map(static fn (Tag $tag): Tag => $known[$tag->key()] ?? $tag, $tags);
    }
}
