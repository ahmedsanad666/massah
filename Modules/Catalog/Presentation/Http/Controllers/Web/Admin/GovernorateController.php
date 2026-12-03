<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Business\Actions\SetGovernorateActiveAction;
use Modules\Catalog\Business\Actions\UpdateGovernorateAction;
use Modules\Catalog\Business\DTOs\UpdateGovernorateData;
use Modules\Catalog\Business\Services\GovernorateQueryService;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\Presentation\Http\Requests\UpdateGovernorateRequest;
use Modules\Core\Enums\Permission;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
// There is no store or destroy: the 27 governorates come from the seeder, and the
// permissions only allow viewing and editing them.
final class GovernorateController extends Controller
{
    public function index(GovernorateQueryService $governorates): Response
    {
        $this->denyUnless(Permission::GovernoratesView);

        return Inertia::render('Admin/Catalog/Governorates/Index', [
            'governorates' => $governorates->listForAdmin(),
        ]);
    }

    public function update(
        UpdateGovernorateRequest $request,
        Governorate $governorate,
        UpdateGovernorateAction $update,
    ): RedirectResponse {
        $update->execute($governorate, UpdateGovernorateData::fromRequest($request));

        return redirect()->back()->with('success', 'تم تحديث المحافظة بنجاح.');
    }

    public function activate(Governorate $governorate, SetGovernorateActiveAction $activate): RedirectResponse
    {
        $this->denyUnless(Permission::GovernoratesEdit);

        $governorate = $activate->execute($governorate);

        return redirect()->back()->with(
            'success',
            $governorate->is_active ? 'تم تفعيل المحافظة.' : 'تم تعطيل المحافظة.',
        );
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }
}
