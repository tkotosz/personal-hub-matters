<?php

declare(strict_types=1);

namespace App\Application\LinkMatters\Component;

use App\Application\LinkMatters\Data\LinkRequest;
use App\Application\Shared\LoadMatter;
use App\Domain\InvalidInput;
use App\Domain\Link;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotAllowed;
use App\Domain\NotFound;

/**
 * The link checked (no link to itself, no circle) and kept; the same link twice is one. The store can
 * be down: that throws.
 */
final readonly class KeepLink
{
    public function __construct(private LoadMatter $load, private Matters $matters)
    {
    }

    public function __invoke(LinkRequest $request): Matter|NotFound|NotAllowed|InvalidInput
    {
        $kind = LinkKind::tryFrom($request->kind);
        if ($kind === null) {
            return new InvalidInput('INVALID_LINK', ['input', 'kind'], 'A link is BLOCKS, BEFORE, PART_OF or RELATED.');
        }
        $from = $this->load->existing($request->fromId);
        if ($from instanceof NotFound) {
            return $from;
        }
        $to = $this->load->existing($request->toId);
        if ($to instanceof NotFound) {
            return $to;
        }
        $links = $this->matters->links();
        $link = Link::between($from->id, $kind, $to->id, $links);
        if ($link instanceof NotAllowed) {
            return $link;
        }
        foreach ($links as $existing) {
            if ($existing->equals($link)) {
                return $from;
            }
        }
        $this->matters->addLink($link);

        return $from;
    }
}
