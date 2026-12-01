<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Enums;

enum ListingStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Hidden = 'hidden';
}
