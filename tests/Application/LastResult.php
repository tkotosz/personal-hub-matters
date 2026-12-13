<?php

declare(strict_types=1);

namespace App\Tests\Application;

/**
 * What the scenario has done so far: the value or domain error the last use case gave, and the
 * matter it is about ("it"), with every matter started by its title. Behat makes the container
 * anew for each scenario, so each scenario starts with a new one.
 */
final class LastResult
{
    /** the value or domain error the last use case gave; null before any use case ran */
    public mixed $value = null;

    /** the id of the matter "it" means */
    public ?string $matterId = null;

    /** @var array<string, string> matter ids by title */
    public array $ids = [];
}
