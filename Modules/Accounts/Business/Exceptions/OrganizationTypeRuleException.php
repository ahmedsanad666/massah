<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Exceptions;

use RuntimeException;

// WHY: A business rule failure, not an HTTP concern. The controller maps it to a validation error.
final class OrganizationTypeRuleException extends RuntimeException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
