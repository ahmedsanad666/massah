<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Modules\Accounts\Data\Models\Account;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Account>
 */
interface AccountRepositoryInterface extends RepositoryInterface
{
    public function findByPublicId(string $publicId): ?Account;

    public function findByEmail(string $email): ?Account;
}
