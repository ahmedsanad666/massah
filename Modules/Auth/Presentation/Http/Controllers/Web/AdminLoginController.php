<?php

declare(strict_types=1);

namespace Modules\Auth\Presentation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Business\Actions\LoginAdminAction;
use Modules\Auth\Business\DTOs\AdminLoginData;
use Modules\Auth\Presentation\Http\Requests\AdminLoginRequest;

final class AdminLoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Admin/Auth/Login');
    }

    public function store(AdminLoginRequest $request, LoginAdminAction $loginAdmin): RedirectResponse
    {
        $admin = $loginAdmin->execute(AdminLoginData::fromRequest($request));

        // WHY: admins has no remember_token column per ERD, so remember stays false.
        Auth::guard('admin')->login($admin, false);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        // WHY: invalidate() would log out the account guard too, because both guards share this session.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
