<?php

declare(strict_types=1);

namespace Modules\Admins\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Admins\Business\Actions\CreateRoleAction;
use Modules\Admins\Business\Actions\DeleteRoleAction;
use Modules\Admins\Business\Actions\UpdateRoleAction;
use Modules\Admins\Business\DTOs\SaveRoleData;
use Modules\Admins\Business\Exceptions\AdminRuleException;
use Modules\Admins\Business\Services\RoleQueryService;
use Modules\Admins\Presentation\Http\Requests\StoreRoleRequest;
use Modules\Admins\Presentation\Http\Requests\UpdateRoleRequest;
use Modules\Core\Enums\Permission;
use Spatie\Permission\Models\Role;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class RoleController extends Controller
{
    public function index(RoleQueryService $roles): Response
    {
        $this->denyUnless(Permission::RolesManage);

        return Inertia::render('Admin/Admins/Roles', [
            'roles' => $roles->listForAdmin(),
            'permissionGroups' => $roles->permissionGroups(),
        ]);
    }

    public function store(StoreRoleRequest $request, CreateRoleAction $create): RedirectResponse
    {
        $this->guard(fn () => $create->execute(SaveRoleData::fromRequest($request)));

        return redirect()->back()->with('success', 'تم إنشاء الدور بنجاح.');
    }

    public function update(UpdateRoleRequest $request, Role $role, UpdateRoleAction $update): RedirectResponse
    {
        $this->guard(fn () => $update->execute($role, SaveRoleData::fromRequest($request)));

        return redirect()->back()->with('success', 'تم تحديث الدور بنجاح.');
    }

    public function destroy(Role $role, DeleteRoleAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::RolesManage);

        $this->guard(fn () => $delete->execute($role));

        return redirect()->back()->with('success', 'تم حذف الدور.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }

    private function guard(callable $callback): void
    {
        try {
            $callback();
        } catch (AdminRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }
    }
}
