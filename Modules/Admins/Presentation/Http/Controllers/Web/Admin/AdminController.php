<?php

declare(strict_types=1);

namespace Modules\Admins\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Admins\Business\Actions\CreateAdminAction;
use Modules\Admins\Business\Actions\DeleteAdminAction;
use Modules\Admins\Business\Actions\SetAdminActiveAction;
use Modules\Admins\Business\Actions\UpdateAdminAction;
use Modules\Admins\Business\DTOs\CreateAdminData;
use Modules\Admins\Business\DTOs\UpdateAdminData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Business\Services\AdminQueryService;
use Modules\Admins\Business\Services\RoleQueryService;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\Presentation\Http\Requests\StoreAdminRequest;
use Modules\Admins\Presentation\Http\Requests\UpdateAdminRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class AdminController extends Controller
{
    public function index(AdminQueryService $admins, RoleQueryService $roles): Response
    {
        $this->denyUnless(Permission::AdminsView);

        return Inertia::render('Admin/Admins/Index', [
            'admins' => $admins->listForAdmin(),
            'roleOptions' => $roles->options(),
            'actorIsSuperAdmin' => $this->actor()->hasRole(Admin::SUPER_ADMIN_ROLE),
        ]);
    }

    public function store(StoreAdminRequest $request, CreateAdminAction $create): RedirectResponse
    {
        $this->guard(fn () => $create->execute(CreateAdminData::fromRequest($request), $this->actor()));

        return redirect()->back()->with('success', 'تم إنشاء المشرف بنجاح.');
    }

    public function update(UpdateAdminRequest $request, Admin $admin, UpdateAdminAction $update): RedirectResponse
    {
        $this->guard(fn () => $update->execute($admin, UpdateAdminData::fromRequest($request), $this->actor()));

        return redirect()->back()->with('success', 'تم تحديث المشرف بنجاح.');
    }

    public function activate(Admin $admin, SetAdminActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::AdminsEdit);

        $admin = $this->guard(fn () => $activate->execute($admin, $this->actor()));

        return redirect()->back()->with(
            'success',
            $admin->is_active ? 'تم تفعيل المشرف.' : 'تم إيقاف المشرف.',
        );
    }

    public function destroy(Admin $admin, DeleteAdminAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::AdminsDelete);

        $this->guard(fn () => $delete->execute($admin, $this->actor()));

        return redirect()->back()->with('success', 'تم حذف المشرف.');
    }

    private function actor(): Admin
    {
        $admin = request()->user('admin');
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless($this->actor()->can($permission->value), 403);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (AdminRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }
    }
}
