<?php

declare(strict_types=1);

namespace App\Domain;

/** A day of the week, by RFC 5545's names; its number as ISO 8601 counts (Monday 1). */
enum Weekday: string
{
    case Monday = 'MO';
    case Tuesday = 'TU';
    case Wednesday = 'WE';
    case Thursday = 'TH';
    case Friday = 'FR';
    case Saturday = 'SA';
    case Sunday = 'SU';

    public function number(): int
    {
        return match ($this) {
            self::Monday => 1,
            self::Tuesday => 2,
            self::Wednesday => 3,
            self::Thursday => 4,
            self::Friday => 5,
            self::Saturday => 6,
            self::Sunday => 7,
        };
    }

    public function short(): string
    {
        return strtolower(substr($this->name, 0, 3));
    }
}
