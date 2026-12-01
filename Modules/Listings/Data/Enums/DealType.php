<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Enums;

enum DealType: string
{
    case Sale = 'sale';
    case Rent = 'rent';
}
