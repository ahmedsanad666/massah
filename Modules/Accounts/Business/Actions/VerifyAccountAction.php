<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

final class VerifyAccountAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    public function execute(Account $account, int $adminId): Account
    {
        // WHY: The badge date is the first time it was granted. Verifying again must not move it.
        if ($account->verified_at !== null) {
            return $account;
        }

        return $this->accounts->update($account, [
            'verified_at' => now(),
            'verified_by_admin_id' => $adminId,
        ]);
    }
}
