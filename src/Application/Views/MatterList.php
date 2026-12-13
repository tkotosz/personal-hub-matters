<?php

declare(strict_types=1);

namespace App\Application\Views;

/**
 * Which list of matters: the shelf (open, without a time, recently touched first), the recent
 * ones (open, for the share picker), found by words, the closed and past ones (newest first), the
 * deleted ones.
 */
enum MatterList: string
{
    case Shelf = 'SHELF';
    case Recent = 'RECENT';
    case Found = 'FOUND';
    case Closed = 'CLOSED';
    case Deleted = 'DELETED';
}
