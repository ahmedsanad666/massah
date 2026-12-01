<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Enums;

enum ListingCondition: string
{
    case New = 'new';
    case Used = 'used';
    case Refurbished = 'refurbished';
}
