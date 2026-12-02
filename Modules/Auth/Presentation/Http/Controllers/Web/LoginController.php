<?php

declare(strict_types=1);

namespace Modules\Auth\Presentation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Business\Actions\LoginAccountAction;
use Modules\Auth\Business\DTOs\AccountLoginData;
use Modules\Auth\Presentation\Http\Requests\AccountLoginRequest;

final class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(AccountLoginRequest $request, LoginAccountAction $loginAccount): RedirectResponse
    {
        $account = $loginAccount->execute(AccountLoginData::fromRequest($request));

        // WHY: accounts has no remember_token column per ERD, so remember stays false.
        Auth::guard('web')->login($account, false);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // WHY: invalidate() would drop the admin guard too, because both guards
        // share this session. Regenerating the id and CSRF token keeps the
        // admin login in place and still rotates the account session.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
