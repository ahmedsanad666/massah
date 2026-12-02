<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class MarkAccountEmailVerifiedAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    /**
     * WHY: Auth confirms the signed link, then Accounts owns the write
     * to email_verified_at.
     */
    public function execute(Account $account): Account
    {
        if ($account->hasVerifiedEmail()) {
            return $account;
        }

        return $this->accounts->update($account, [
            'email_verified_at' => now(),
        ]);
    }
}
