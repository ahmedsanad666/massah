<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Business\Actions\CreateBrandAction;
use Modules\Catalog\Business\Actions\DeleteBrandAction;
use Modules\Catalog\Business\Actions\SetBrandActiveAction;
use Modules\Catalog\Business\Actions\UpdateBrandAction;
use Modules\Catalog\Business\DTOs\CreateBrandData;
use Modules\Catalog\Business\DTOs\UpdateBrandData;
use Modules\Catalog\Business\Exceptions\BrandRuleException;
use Modules\Catalog\Business\Services\BrandQueryService;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Presentation\Http\Requests\StoreBrandRequest;
use Modules\Catalog\Presentation\Http\Requests\UpdateBrandRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class BrandController extends Controller
{
    public function index(BrandQueryService $brands): Response
    {
        $this->denyUnless(Permission::BrandsView);

        return Inertia::render('Admin/Catalog/Brands/Index', [
            'brands' => $brands->listForAdmin(),
        ]);
    }

    public function store(StoreBrandRequest $request, CreateBrandAction $create): RedirectResponse
    {
        $create->execute(CreateBrandData::fromRequest($request));

        return redirect()->back()->with('success', 'تم إنشاء الماركة بنجاح.');
    }

    public function update(
        UpdateBrandRequest $request,
        EquipmentBrand $brand,
        UpdateBrandAction $update,
    ): RedirectResponse {
        $update->execute($brand, UpdateBrandData::fromRequest($request));

        return redirect()->back()->with('success', 'تم تحديث الماركة بنجاح.');
    }

    public function activate(EquipmentBrand $brand, SetBrandActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::BrandsEdit);

        $brand = $activate->execute($brand);

        return redirect()->back()->with(
            'success',
            $brand->is_active ? 'تم تفعيل الماركة.' : 'تم تعطيل الماركة.',
        );
    }

    public function destroy(EquipmentBrand $brand, DeleteBrandAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::BrandsDelete);

        try {
            $delete->execute($brand);
        } catch (BrandRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()->back()->with('success', 'تم حذف الماركة.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
