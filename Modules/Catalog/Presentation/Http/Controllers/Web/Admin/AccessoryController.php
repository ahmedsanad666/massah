<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Business\Actions\CreateAccessoryAction;
use Modules\Catalog\Business\Actions\DeleteAccessoryAction;
use Modules\Catalog\Business\Actions\SetAccessoryActiveAction;
use Modules\Catalog\Business\Actions\UpdateAccessoryAction;
use Modules\Catalog\Business\DTOs\CreateAccessoryData;
use Modules\Catalog\Business\DTOs\UpdateAccessoryData;
use Modules\Catalog\Business\Exceptions\AccessoryRuleException;
use Modules\Catalog\Business\Services\AccessoryQueryService;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\Presentation\Http\Requests\StoreAccessoryRequest;
use Modules\Catalog\Presentation\Http\Requests\UpdateAccessoryRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class AccessoryController extends Controller
{
    public function index(AccessoryQueryService $accessories): Response
    {
        $this->denyUnless(Permission::AccessoriesView);

        return Inertia::render('Admin/Catalog/Accessories/Index', [
            'accessories' => $accessories->listForAdmin(),
        ]);
    }

    public function store(StoreAccessoryRequest $request, CreateAccessoryAction $create): RedirectResponse
    {
        $create->execute(CreateAccessoryData::fromRequest($request));

        return redirect()->back()->with('success', 'تم إنشاء الملحق بنجاح.');
    }

    public function update(
        UpdateAccessoryRequest $request,
        Accessory $accessory,
        UpdateAccessoryAction $update,
    ): RedirectResponse {
        $update->execute($accessory, UpdateAccessoryData::fromRequest($request));

        return redirect()->back()->with('success', 'تم تحديث الملحق بنجاح.');
    }

    public function activate(Accessory $accessory, SetAccessoryActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::AccessoriesEdit);

        $accessory = $activate->execute($accessory);

        return redirect()->back()->with(
            'success',
            $accessory->is_active ? 'تم تفعيل الملحق.' : 'تم تعطيل الملحق.',
        );
    }

    public function destroy(Accessory $accessory, DeleteAccessoryAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::AccessoriesDelete);

        try {
            $delete->execute($accessory);
        } catch (AccessoryRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()->back()->with('success', 'تم حذف الملحق.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
