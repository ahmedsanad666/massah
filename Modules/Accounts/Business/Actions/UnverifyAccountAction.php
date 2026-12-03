<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class UnverifyAccountAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    public function execute(Account $account): Account
    {
        return $this->accounts->update($account, [
            'verified_at' => null,
            'verified_by_admin_id' => null,
        ]);
    }
}
