<?php

declare(strict_types=1);

namespace Modules\Settings\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Settings\Business\Actions\UpdateSettingsAction;
use Modules\Settings\Business\DTOs\UpdateSettingsData;
use Modules\Settings\Business\Services\SettingsQueryService;
use Modules\Settings\Presentation\Http\Requests\UpdateSettingsRequest;

final class SiteSettingController extends Controller
{
    public function index(SettingsQueryService $settings): Response
    {
        // WHY: settings.edit guards both viewing and saving; there is no separate view permission.
        abort_unless(request()->user('admin')?->can(Permission::SettingsEdit->value) ?? false, 403);

        return Inertia::render('Admin/Settings/Index', [
            'settings' => $settings->forAdmin(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, UpdateSettingsAction $update): RedirectResponse
    {
        $update->execute(UpdateSettingsData::fromRequest($request));

        return redirect()->back()->with('success', 'تم حفظ إعدادات الموقع بنجاح.');
    }
}
