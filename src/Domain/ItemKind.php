<?php

declare(strict_types=1);

namespace App\Domain;

/** What an item in a matter's timeline is. A screenshot is a file whose media type is an image. */
enum ItemKind: string
{
    case Note = 'NOTE';
    case Link = 'LINK';
    case File = 'FILE';
}
