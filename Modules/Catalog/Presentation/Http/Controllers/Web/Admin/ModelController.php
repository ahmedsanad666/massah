<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Business\Actions\CreateModelAction;
use Modules\Catalog\Business\Actions\DeleteModelAction;
use Modules\Catalog\Business\Actions\SetModelActiveAction;
use Modules\Catalog\Business\Actions\UpdateModelAction;
use Modules\Catalog\Business\DTOs\CreateModelData;
use Modules\Catalog\Business\DTOs\UpdateModelData;
use Modules\Catalog\Business\Exceptions\ModelRuleException;
use Modules\Catalog\Business\Services\ModelQueryService;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\Presentation\Http\Requests\StoreModelRequest;
use Modules\Catalog\Presentation\Http\Requests\UpdateModelRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class ModelController extends Controller
{
    public function index(ModelQueryService $models): Response
    {
        $this->denyUnless(Permission::ModelsView);

        return Inertia::render('Admin/Catalog/Models/Index', [
            'models' => $models->listForAdmin(),
            'options' => $models->formOptions(),
        ]);
    }

    public function store(StoreModelRequest $request, CreateModelAction $create): RedirectResponse
    {
        try {
            $create->execute(CreateModelData::fromRequest($request));
        } catch (ModelRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم إنشاء الموديل بنجاح.');
    }

    public function update(
        UpdateModelRequest $request,
        EquipmentModel $model,
        UpdateModelAction $update,
    ): RedirectResponse {
        try {
            $update->execute($model, UpdateModelData::fromRequest($request));
        } catch (ModelRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم تحديث الموديل بنجاح.');
    }

    public function activate(EquipmentModel $model, SetModelActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::ModelsEdit);

        $model = $activate->execute($model);

        return redirect()->back()->with(
            'success',
            $model->is_active ? 'تم تفعيل الموديل.' : 'تم تعطيل الموديل.',
        );
    }

    public function destroy(EquipmentModel $model, DeleteModelAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::ModelsDelete);

        try {
            $delete->execute($model);
        } catch (ModelRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم حذف الموديل.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }

    private function validationError(ModelRuleException $exception): ValidationException
    {
        return ValidationException::withMessages([
            $exception->field => $exception->getMessage(),
        ]);
    }
}
