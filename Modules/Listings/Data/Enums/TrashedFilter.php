<?php

declare(strict_types=1);

namespace Modules\Listings\Data\Enums;

// WHY: An enum instead of 'with' / 'only' strings, so a typo cannot silently change what the admin sees.
enum TrashedFilter: string
{
    case Without = 'without';
    case With = 'with';
    case Only = 'only';
}
