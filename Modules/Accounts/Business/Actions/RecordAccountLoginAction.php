<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class RecordAccountLoginAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    /**
     * WHY: Accounts owns the accounts table. Auth calls this Action instead of
     * writing to another module's table directly.
     */
    public function execute(Account $account): Account
    {
        return $this->accounts->update($account, [
            'last_login_at' => now(),
        ]);
    }
}
