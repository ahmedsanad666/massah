<?php

declare(strict_types=1);

namespace Modules\Auth\Business\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Accounts\Business\Actions\RecordAccountLoginAction;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Auth\Business\DTOs\AccountLoginData;

final class LoginAccountAction
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
        private readonly RecordAccountLoginAction $recordAccountLogin,
    ) {}

    /**
     * Verify account credentials and active status, enforcing rate limits.
     *
     * @throws ValidationException
     */
    public function execute(AccountLoginData $data): Account
    {
        $throttleKey = $data->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "تم تجاوز عدد محاولات الدخول المسموح بها. يرجى المحاولة بعد {$seconds} ثانية.",
            ]);
        }

        // WHY: Read via AccountRepositoryInterface so Auth stays decoupled from Eloquent.
        $account = $this->accounts->findByEmail($data->email);

        if ($account === null || ! Hash::check($data->password, $account->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة. يرجى التحقق من البريد الإلكتروني وكلمة المرور.',
            ]);
        }

        if (! $account->is_active) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب موقوف حالياً. تواصل مع إدارة المنصة.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // WHY: Delegate the accounts-table write to the owning module's Action.
        return $this->recordAccountLogin->execute($account);
    }
}
