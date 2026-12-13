<?php

declare(strict_types=1);

namespace App\Application\UnlinkMatters\Component;

use App\Application\LinkMatters\Data\LinkRequest;
use App\Application\Shared\LoadMatter;
use App\Domain\InvalidInput;
use App\Domain\Link;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotFound;

/** The link removed (no link there: nothing to do). The store can be down: that throws. */
final readonly class DropLink
{
    public function __construct(private LoadMatter $load, private Matters $matters)
    {
    }

    public function __invoke(LinkRequest $request): Matter|NotFound|InvalidInput
    {
        $kind = LinkKind::tryFrom($request->kind);
        if ($kind === null) {
            return new InvalidInput('INVALID_LINK', ['input', 'kind'], 'A link is BLOCKS, BEFORE, PART_OF or RELATED.');
        }
        $from = $this->load->existing($request->fromId);
        if ($from instanceof NotFound) {
            return $from;
        }
        $related = $kind === LinkKind::Related && strcmp($request->fromId, $request->toId) > 0;
        $this->matters->removeLink(
            $related ? Link::restore(
                $request->toId,
                $kind,
                $request->fromId,
            ) : Link::restore($request->fromId, $kind, $request->toId),
        );

        return $from;
    }
}
