<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\Enums;

enum AccountType: string
{
    case Individual = 'individual';
    case Organization = 'organization';
}
