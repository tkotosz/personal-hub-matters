<?php

declare(strict_types=1);

namespace App\Domain;

/** How often a recurring matter comes back (RFC 5545's FREQ, the four a person's life needs). */
enum Frequency: string
{
    case Daily = 'DAILY';
    case Weekly = 'WEEKLY';
    case Monthly = 'MONTHLY';
    case Yearly = 'YEARLY';
}
