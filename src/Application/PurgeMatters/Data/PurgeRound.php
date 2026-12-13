<?php

declare(strict_types=1);

namespace App\Application\PurgeMatters\Data;

/** The command: purge the matters deleted more than 30 days ago (the worker asks once a day). */
final readonly class PurgeRound
{
}
