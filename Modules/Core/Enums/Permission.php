<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

enum Permission: string
{
    case DashboardView = 'dashboard.view';

    case ListingsView = 'listings.view';
    case ListingsCreate = 'listings.create';
    case ListingsEdit = 'listings.edit';
    case ListingsDelete = 'listings.delete';
    case ListingsModerate = 'listings.moderate';

    case CategoriesView = 'categories.view';
    case CategoriesCreate = 'categories.create';
    case CategoriesEdit = 'categories.edit';
    case CategoriesDelete = 'categories.delete';

    case BrandsView = 'brands.view';
    case BrandsCreate = 'brands.create';
    case BrandsEdit = 'brands.edit';
    case BrandsDelete = 'brands.delete';

    case GovernoratesView = 'governorates.view';
    case GovernoratesEdit = 'governorates.edit';

    case AccountsView = 'accounts.view';
    case AccountsVerify = 'accounts.verify';
    case AccountsDeactivate = 'accounts.deactivate';

    case AdminsView = 'admins.view';
    case AdminsCreate = 'admins.create';
    case AdminsEdit = 'admins.edit';
    case AdminsDelete = 'admins.delete';

    case RolesManage = 'roles.manage';
    case ActivityLogView = 'activity_log.view';
    case SettingsEdit = 'settings.edit';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
