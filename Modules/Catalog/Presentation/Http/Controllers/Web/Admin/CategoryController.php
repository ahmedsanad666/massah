<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Business\Actions\CreateCategoryAction;
use Modules\Catalog\Business\Actions\DeleteCategoryAction;
use Modules\Catalog\Business\Actions\SetCategoryActiveAction;
use Modules\Catalog\Business\Actions\UpdateCategoryAction;
use Modules\Catalog\Business\DTOs\CreateCategoryData;
use Modules\Catalog\Business\DTOs\UpdateCategoryData;
use Modules\Catalog\Business\Exceptions\CategoryRuleException;
use Modules\Catalog\Business\Services\CategoryQueryService;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Presentation\Http\Requests\StoreCategoryRequest;
use Modules\Catalog\Presentation\Http\Requests\UpdateCategoryRequest;
use Modules\Core\Enums\Permission;

final class CategoryController extends Controller
{
    public function index(CategoryQueryService $categories): Response
    {
        $this->denyUnless(Permission::CategoriesView);

        return Inertia::render('Admin/Catalog/Categories/Index', [
            'categories' => $categories->listForAdmin(),
            'icons' => $categories->iconKeys(),
        ]);
    }

    public function store(StoreCategoryRequest $request, CreateCategoryAction $create): RedirectResponse
    {
        try {
            $create->execute(CreateCategoryData::fromRequest($request));
        } catch (CategoryRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم إنشاء التصنيف بنجاح.');
    }

    public function update(
        UpdateCategoryRequest $request,
        EquipmentCategory $category,
        UpdateCategoryAction $update,
    ): RedirectResponse {
        try {
            $update->execute($category, UpdateCategoryData::fromRequest($request));
        } catch (CategoryRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم تحديث التصنيف بنجاح.');
    }

    public function activate(EquipmentCategory $category, SetCategoryActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::CategoriesEdit);

        $category = $activate->execute($category);

        return redirect()->back()->with(
            'success',
            $category->is_active ? 'تم تفعيل التصنيف.' : 'تم إخفاء التصنيف.',
        );
    }

    public function destroy(EquipmentCategory $category, DeleteCategoryAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::CategoriesDelete);

        try {
            $delete->execute($category);
        } catch (CategoryRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم حذف التصنيف.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }

    private function validationError(CategoryRuleException $exception): ValidationException
    {
        return ValidationException::withMessages([
            $exception->field => $exception->getMessage(),
        ]);
    }
}
