<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\NotFound;
use RuntimeException;

/** A matter by id for a change: not there, or deleted, is `NotFound` (a deleted one only for restoring). */
final readonly class LoadMatter
{
    public function __construct(private Matters $matters)
    {
    }

    /** @throws RuntimeException the store is down */
    public function existing(string $id): Matter|NotFound
    {
        $matter = $this->matters->get($id);

        return $matter === null || $matter->deletedAt !== null ? new NotFound($id) : $matter;
    }

    /** @throws RuntimeException the store is down */
    public function deleted(string $id): Matter|NotFound
    {
        $matter = $this->matters->get($id);

        return $matter === null || $matter->deletedAt === null ? new NotFound($id, 'No such deleted matter') : $matter;
    }
}
