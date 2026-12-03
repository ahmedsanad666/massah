<?php

declare(strict_types=1);

namespace Modules\Accounts\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Accounts\Business\Actions\SetAccountActiveAction;
use Modules\Accounts\Business\Actions\UnverifyAccountAction;
use Modules\Accounts\Business\Actions\VerifyAccountAction;
use Modules\Accounts\Business\DTOs\AccountFiltersData;
use Modules\Accounts\Business\Services\AccountQueryService;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\Presentation\Http\Requests\AccountFiltersRequest;
use Modules\Admins\Data\Models\Admin;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
// There is no store or destroy: people register themselves, and these permissions
// only allow viewing, verifying and deactivating.
final class AccountController extends Controller
{
    public function index(AccountFiltersRequest $request, AccountQueryService $accounts): Response
    {
        $filters = AccountFiltersData::fromRequest($request);

        return Inertia::render('Admin/Accounts/Index', [
            'accounts' => $accounts->paginateForAdmin($filters),
            'filters' => $filters->toQuery(),
        ]);
    }

    public function show(Account $account, AccountQueryService $accounts): Response
    {
        $this->denyUnless(Permission::AccountsView);

        $detail = $accounts->findForAdmin($account->public_id);

        abort_if($detail === null, 404);

        return Inertia::render('Admin/Accounts/Show', [
            'account' => $detail,
        ]);
    }

    public function verify(Account $account, VerifyAccountAction $verify): RedirectResponse
    {
        $this->denyUnless(Permission::AccountsVerify);

        $admin = request()->user('admin');
        abort_unless($admin instanceof Admin, 403);

        $verify->execute($account, $admin->id);

        return redirect()->back()->with('success', 'تم توثيق الحساب.');
    }

    public function unverify(Account $account, UnverifyAccountAction $unverify): RedirectResponse
    {
        $this->denyUnless(Permission::AccountsVerify);

        $unverify->execute($account);

        return redirect()->back()->with('success', 'تم إزالة شارة التوثيق.');
    }

    public function activate(Account $account, SetAccountActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::AccountsDeactivate);

        $account = $activate->execute($account);

        return redirect()->back()->with(
            'success',
            $account->is_active ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.',
        );
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
