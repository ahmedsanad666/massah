<?php

declare(strict_types=1);

namespace Modules\Auth\Business\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Admins\Business\Actions\RecordAdminLoginAction;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Auth\Business\DTOs\AdminLoginData;

final class LoginAdminAction
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly RecordAdminLoginAction $recordAdminLogin,
    ) {}

    /**
     * Verify admin credentials and account status, enforcing rate limits.
     *
     * @throws ValidationException
     */
    public function execute(AdminLoginData $data): Admin
    {
        $throttleKey = $data->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "تم تجاوز عدد محاولات الدخول المسموح بها. يرجى المحاولة بعد {$seconds} ثانية.",
            ]);
        }

        // WHY: Read via AdminRepositoryInterface so Auth stays decoupled from Eloquent.
        $admin = $this->admins->findByEmail($data->email);

        if ($admin === null || ! Hash::check($data->password, $admin->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة. يرجى التحقق من البريد الإلكتروني وكلمة المرور.',
            ]);
        }

        if (! $admin->is_active) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب الإداري موقوف حالياً. تواصل مع المسؤول الرئيسي.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // WHY: Delegate the admins-table write to the owning module's Action.
        return $this->recordAdminLogin->execute($admin);
    }
}
