<?php

declare(strict_types=1);

namespace Modules\Admins\Business\Services;

use Modules\Core\Enums\Permission;

/**
 * Arabic labels for the permission checkboxes on the role form.
 *
 * WHY: The enum is the source of the permission names. Labels live here so the
 * page does not invent a permission the server does not know.
 */
final class PermissionCatalog
{
    /**
     * @return list<array{key: string, label: string, permissions: list<array{name: string, label: string}>}>
     */
    public function groups(): array
    {
        $grouped = [];

        foreach (Permission::cases() as $permission) {
            [$resource, $action] = explode('.', $permission->value, 2);
            $grouped[$resource][] = [
                'name' => $permission->value,
                'label' => $this->actionLabel($action),
            ];
        }

        $groups = [];

        foreach ($this->groupLabels() as $key => $label) {
            if (! isset($grouped[$key])) {
                continue;
            }

            $groups[] = [
                'key' => $key,
                'label' => $label,
                'permissions' => $grouped[$key],
            ];
        }

        return $groups;
    }

    /**
     * @return array<string, string>
     */
    private function groupLabels(): array
    {
        return [
            'dashboard' => 'لوحة التحكم',
            'listings' => 'الإعلانات',
            'categories' => 'التصنيفات',
            'brands' => 'الماركات',
            'governorates' => 'المحافظات',
            'models' => 'الموديلات',
            'accessories' => 'الملحقات',
            'calibration_centers' => 'مراكز المعايرة',
            'accounts' => 'الحسابات',
            'organization_types' => 'أنواع الشركاء',
            'admins' => 'المشرفون',
            'roles' => 'الأدوار',
            'activity_log' => 'السجل',
            'settings' => 'الإعدادات',
        ];
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'view' => 'عرض',
            'create' => 'إضافة',
            'edit' => 'تعديل',
            'delete' => 'حذف',
            'moderate' => 'مراجعة',
            'verify' => 'توثيق',
            'deactivate' => 'إيقاف',
            'manage' => 'إدارة',
            default => $action,
        };
    }
}
