<?php

declare(strict_types=1);

namespace Modules\Accounts\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Accounts\Business\Actions\CreateOrganizationTypeAction;
use Modules\Accounts\Business\Actions\DeleteOrganizationTypeAction;
use Modules\Accounts\Business\Actions\SetOrganizationTypeActiveAction;
use Modules\Accounts\Business\Actions\UpdateOrganizationTypeAction;
use Modules\Accounts\Business\DTOs\CreateOrganizationTypeData;
use Modules\Accounts\Business\DTOs\UpdateOrganizationTypeData;
use Modules\Accounts\Business\Exceptions\OrganizationTypeRuleException;
use Modules\Accounts\Business\Services\OrganizationTypeQueryService;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\Presentation\Http\Requests\StoreOrganizationTypeRequest;
use Modules\Accounts\Presentation\Http\Requests\UpdateOrganizationTypeRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class OrganizationTypeController extends Controller
{
    public function index(OrganizationTypeQueryService $types): Response
    {
        $this->denyUnless(Permission::OrganizationTypesView);

        return Inertia::render('Admin/Accounts/OrganizationTypes/Index', [
            'organizationTypes' => $types->listForAdmin(),
        ]);
    }

    public function store(StoreOrganizationTypeRequest $request, CreateOrganizationTypeAction $create): RedirectResponse
    {
        $create->execute(CreateOrganizationTypeData::fromRequest($request));

        return redirect()->back()->with('success', 'تم إنشاء النوع بنجاح.');
    }

    public function update(
        UpdateOrganizationTypeRequest $request,
        OrganizationType $organizationType,
        UpdateOrganizationTypeAction $update,
    ): RedirectResponse {
        $update->execute($organizationType, UpdateOrganizationTypeData::fromRequest($request));

        return redirect()->back()->with('success', 'تم تحديث النوع بنجاح.');
    }

    public function activate(OrganizationType $organizationType, SetOrganizationTypeActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::OrganizationTypesEdit);

        $organizationType = $activate->execute($organizationType);

        return redirect()->back()->with(
            'success',
            $organizationType->is_active ? 'تم تفعيل النوع.' : 'تم تعطيل النوع.',
        );
    }

    public function destroy(OrganizationType $organizationType, DeleteOrganizationTypeAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::OrganizationTypesDelete);

        try {
            $delete->execute($organizationType);
        } catch (OrganizationTypeRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()->back()->with('success', 'تم حذف النوع.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
