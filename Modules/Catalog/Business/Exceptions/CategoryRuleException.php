<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Exceptions;

use RuntimeException;

final class CategoryRuleException extends RuntimeException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
