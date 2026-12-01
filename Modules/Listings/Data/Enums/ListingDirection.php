<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Enums;

enum ListingDirection: string
{
    case Offer = 'offer';
    case Request = 'request';
}
