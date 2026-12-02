<?php

declare(strict_types=1);

namespace Modules\Auth\Presentation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Accounts\Business\Actions\MarkAccountEmailVerifiedAction;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Throwable;

final class EmailVerificationController extends Controller
{
    public function notice(): Response
    {
        return Inertia::render('Auth/VerifyEmail');
    }

    public function verify(
        Request $request,
        string $publicId,
        string $hash,
        AccountRepositoryInterface $accounts,
        MarkAccountEmailVerifiedAction $markVerified,
    ): RedirectResponse {
        $authenticated = $request->user('web');

        if (! $authenticated instanceof Account) {
            abort(403);
        }

        $account = $accounts->findByPublicId($publicId);
        $emailHash = sha1($authenticated->getEmailForVerification());

        if (
            $account === null
            || $account->isNot($authenticated)
            || ! hash_equals($emailHash, $hash)
        ) {
            abort(403);
        }

        $markVerified->execute($account);

        return redirect()->route('home');
    }

    public function send(Request $request): RedirectResponse
    {
        $account = $request->user('web');

        if (! $account instanceof Account) {
            abort(403);
        }

        if ($account->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        // WHY: Same as registration. A failed send is reported to the user, not as a 500 error.
        try {
            $account->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::warning('Verification email could not be resent.', [
                'account_id' => $account->id,
                'exception' => $exception->getMessage(),
            ]);

            return back()->with('error', 'تعذّر إرسال بريد التأكيد الآن. يرجى المحاولة مرة أخرى بعد قليل.');
        }

        return back()->with('success', 'تم إرسال رابط التأكيد إلى بريدك الإلكتروني.');
    }
}
