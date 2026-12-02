<?php

declare(strict_types=1);

namespace Modules\Auth\Presentation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Accounts\Business\Actions\RegisterAccountAction;
use Modules\Accounts\Business\DTOs\RegisterAccountData;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;
use Modules\Auth\Presentation\Http\Requests\RegisterAccountRequest;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Throwable;

final class RegisterController extends Controller
{
    public function show(
        OrganizationTypeRepositoryInterface $organizationTypes,
        GovernorateRepositoryInterface $governorates,
    ): Response {
        return Inertia::render('Auth/Register', [
            'organizationTypes' => $organizationTypes->listActive()
                ->map(fn (OrganizationType $type): array => [
                    'id' => $type->id,
                    'name_ar' => $type->name_ar,
                ])
                ->values()
                ->all(),
            'governorates' => $governorates->listActive()
                ->map(fn (Governorate $governorate): array => [
                    'id' => $governorate->id,
                    'name_ar' => $governorate->name_ar,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(RegisterAccountRequest $request, RegisterAccountAction $register): RedirectResponse
    {
        $account = $register->execute(RegisterAccountData::fromRequest($request));

        // WHY: accounts has no remember_token column per ERD, so remember stays false.
        Auth::guard('web')->login($account, false);
        $request->session()->regenerate();

        // WHY: The account is already saved and logged in. A mail failure must not
        // turn a successful registration into a 500 page; the user can resend from the notice page.
        try {
            $account->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Verification email could not be sent after registration.', [
                'account_id' => $account->id,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()->route('verification.notice')
                ->with('error', 'تم إنشاء حسابك، لكن تعذّر إرسال بريد التأكيد. يمكنك إعادة الإرسال من هذه الصفحة.');
        }

        return redirect()->route('verification.notice');
    }
}
