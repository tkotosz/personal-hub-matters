<?php

declare(strict_types=1);

namespace App\Application\PurgeMatters\Component;

use App\Application\PurgeMatters\Data\Purged;
use App\Application\PurgeMatters\Data\PurgeRound;
use App\Application\Shared\OwnerClock;
use App\Domain\Matters;

/**
 * The matters deleted more than 30 days ago removed for good (personal-hub's convention). The store
 * can be down: that throws.
 */
final readonly class PurgeOld
{
    public const int RETENTION_DAYS = 30;

    public function __construct(private Matters $matters, private OwnerClock $clock)
    {
    }

    public function __invoke(PurgeRound $round): Purged
    {
        return new Purged($this->matters->purge($this->clock->now()->modify(sprintf(
            '-%d days',
            self::RETENTION_DAYS,
        ))));
    }
}
