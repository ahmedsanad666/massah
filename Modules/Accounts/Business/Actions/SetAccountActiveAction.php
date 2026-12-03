<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class SetAccountActiveAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    public function execute(Account $account): Account
    {
        return $this->accounts->update($account, [
            'is_active' => ! $account->is_active,
        ]);
    }
}
