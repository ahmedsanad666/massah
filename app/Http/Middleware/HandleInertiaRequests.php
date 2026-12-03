<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Accounts\Data\Models\Account;
use Modules\Admins\Data\Models\Admin;
use Modules\Core\Enums\Permission;
use Modules\Settings\Business\Services\SettingsQueryService;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly SettingsQueryService $siteSettings,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $account = $request->user('web');
        $admin = $request->user('admin');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // WHY: The public layout reads this on every page, so it is shared once
            // instead of each controller passing the logo, name and slogan.
            'site' => $this->siteSettings->forPublicBrand(),
            'auth' => [
                // WHY: Never expose internal bigint id; public_id (ULID) is the external identifier.
                'user' => $account instanceof Account ? [
                    'public_id' => $account->public_id,
                    'email' => $account->email,
                    'account_type' => $account->account_type->value,
                ] : null,
                'admin' => $admin instanceof Admin ? [
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'roles' => $admin->getRoleNames()->values()->all(),
                    // WHY: The page uses this only to hide buttons. The server still authorises every request.
                    'can' => $this->permissionMap($admin),
                ] : null,
            ],
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Every permission mapped to true/false for this admin.
     *
     * WHY: can() runs through Gate::before, so a Super Admin gets true everywhere.
     * Reading the permission list directly would show a Super Admin nothing.
     *
     * @return array<string, bool>
     */
    private function permissionMap(Admin $admin): array
    {
        $map = [];

        foreach (Permission::cases() as $permission) {
            $map[$permission->value] = $admin->can($permission->value);
        }

        return $map;
    }
}
