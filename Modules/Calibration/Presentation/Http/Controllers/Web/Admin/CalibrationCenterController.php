<?php

declare(strict_types=1);

namespace Modules\Calibration\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Calibration\Business\Actions\CreateCalibrationCenterAction;
use Modules\Calibration\Business\Actions\DeleteCalibrationCenterAction;
use Modules\Calibration\Business\Actions\SetCalibrationCenterActiveAction;
use Modules\Calibration\Business\Actions\UpdateCalibrationCenterAction;
use Modules\Calibration\Business\DTOs\CreateCalibrationCenterData;
use Modules\Calibration\Business\DTOs\UpdateCalibrationCenterData;
use Modules\Calibration\Business\Services\CalibrationCenterQueryService;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\Presentation\Http\Requests\StoreCalibrationCenterRequest;
use Modules\Calibration\Presentation\Http\Requests\UpdateCalibrationCenterRequest;
use Modules\Calibration\Presentation\Http\Resources\CalibrationCenterResource;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class CalibrationCenterController extends Controller
{
    public function index(CalibrationCenterQueryService $centers): Response
    {
        $this->denyUnless(Permission::CalibrationCentersView);

        return Inertia::render('Admin/Calibration/Centers/Index', [
            // WHY: resolve() gives the plain array, without the extra "data" wrapper a resource adds in a response.
            'centers' => CalibrationCenterResource::collection($centers->listForAdmin())->resolve(),
            'options' => $centers->formOptions(),
        ]);
    }

    public function store(StoreCalibrationCenterRequest $request, CreateCalibrationCenterAction $create): RedirectResponse
    {
        $create->execute(CreateCalibrationCenterData::fromRequest($request));

        return redirect()->back()->with('success', 'تم إنشاء مركز المعايرة بنجاح.');
    }

    public function update(
        UpdateCalibrationCenterRequest $request,
        CalibrationCenter $center,
        UpdateCalibrationCenterAction $update,
    ): RedirectResponse {
        $update->execute($center, UpdateCalibrationCenterData::fromRequest($request));

        return redirect()->back()->with('success', 'تم تحديث مركز المعايرة بنجاح.');
    }

    public function activate(CalibrationCenter $center, SetCalibrationCenterActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::CalibrationCentersEdit);

        $center = $activate->execute($center);

        return redirect()->back()->with(
            'success',
            $center->is_active ? 'تم تفعيل المركز.' : 'تم تعطيل المركز.',
        );
    }

    public function destroy(CalibrationCenter $center, DeleteCalibrationCenterAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::CalibrationCentersDelete);

        $delete->execute($center);

        return redirect()->back()->with('success', 'تم حذف مركز المعايرة.');
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
