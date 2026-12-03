<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermissions } from '@/Composables/usePermissions';
import { useSidebarCollapsed } from '@/Composables/useSidebarCollapsed';
import type { AdminNavGroup, AdminNavItem } from '@/types';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        activeKey?: string;
        groups?: AdminNavGroup[];
        listingsCount?: number;
        accountsCount?: number;
    }>(),
    {
        open: false,
        activeKey: 'dashboard',
        groups: undefined,
        listingsCount: undefined,
        accountsCount: undefined,
    },
);

const emit = defineEmits<{
    close: [];
    logout: [];
}>();

// WHY: "collapsed" only means something on desktop (lg+). On mobile the sidebar is a drawer
// and always shows full labels, so every collapsed style below is prefixed with `lg:`.
const { collapsed, toggle } = useSidebarCollapsed();

const page = usePage();
const { can } = usePermissions();
const admin = computed(() => page.props.auth.admin);

// WHY: Hiding is enough. A disabled row would still advertise a page the server will reject.
function canSee(item: AdminNavItem): boolean {
    if (!item.permissions || item.permissions.length === 0) {
        return true;
    }

    return item.permissions.some((permission) => can(permission));
}

const adminName = computed(() => admin.value?.name ?? 'مشرف النظام');
const adminRole = computed(
    () => admin.value?.roles[0]?.toUpperCase() ?? 'ADMIN',
);

const adminInitials = computed(() => {
    const parts = adminName.value.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'م';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2);
    }

    return `${parts[0][0]}.${parts[1][0]}`;
});

// Default navigation mirrors Theme/Admin/dashboard.html; pages can override groups or counts as routes come online.
const defaultGroups = computed<AdminNavGroup[]>(() => [
    {
        label: 'الرئيسية',
        items: [
            {
                key: 'dashboard',
                label: 'لوحة التحكم',
                icon: 'grid_view',
                href: '#',
                permissions: ['dashboard.view'],
            },
            {
                key: 'marketplace',
                label: 'السوق الميداني',
                icon: 'storefront',
                href: '/',
                external: true,
            },
        ],
    },
    {
        label: 'المحتوى والتجهيزات',
        items: [
            {
                key: 'listings',
                label: 'الإعلانات والمعدات',
                icon: 'precision_manufacturing',
                href: '/admin/listings',
                badge: props.listingsCount,
                badgeVariant: 'orange',
                permissions: [
                    'listings.view',
                    'listings.create',
                    'listings.edit',
                    'listings.delete',
                    'listings.moderate',
                ],
            },
            {
                key: 'categories',
                label: 'التصنيفات الهندسية',
                icon: 'category',
                href: '/admin/categories',
                permissions: [
                    'categories.view',
                    'categories.create',
                    'categories.edit',
                    'categories.delete',
                ],
            },
            {
                key: 'brands',
                label: 'الماركات',
                icon: 'verified',
                href: '/admin/brands',
                permissions: [
                    'brands.view',
                    'brands.create',
                    'brands.edit',
                    'brands.delete',
                ],
            },
            {
                key: 'models',
                label: 'الموديلات',
                icon: 'deployed_code',
                href: '/admin/models',
                permissions: [
                    'models.view',
                    'models.create',
                    'models.edit',
                    'models.delete',
                ],
            },
            {
                key: 'accessories',
                label: 'الملحقات',
                icon: 'extension',
                href: '/admin/accessories',
                permissions: [
                    'accessories.view',
                    'accessories.create',
                    'accessories.edit',
                    'accessories.delete',
                ],
            },
            {
                key: 'calibration-centers',
                label: 'مراكز المعايرة',
                icon: 'compass_calibration',
                href: '/admin/calibration-centers',
                permissions: [
                    'calibration_centers.view',
                    'calibration_centers.create',
                    'calibration_centers.edit',
                    'calibration_centers.delete',
                ],
            },
            {
                key: 'governorates',
                label: 'المحافظات ومواقع العمل',
                icon: 'map',
                href: '/admin/governorates',
                permissions: ['governorates.view', 'governorates.edit'],
            },
        ],
    },
    {
        label: 'المستخدمين والشركات',
        items: [
            {
                key: 'accounts',
                label: 'الحسابات المسجلة',
                icon: 'group',
                href: '/admin/accounts',
                badge: props.accountsCount,
                badgeVariant: 'muted',
                permissions: [
                    'accounts.view',
                    'accounts.verify',
                    'accounts.deactivate',
                ],
            },
            {
                key: 'organization-types',
                label: 'أنواع الشركاء والمكاتب',
                icon: 'corporate_fare',
                href: '/admin/organization-types',
                permissions: [
                    'organization_types.view',
                    'organization_types.create',
                    'organization_types.edit',
                    'organization_types.delete',
                ],
            },
        ],
    },
    {
        label: 'الإدارة والنظام',
        items: [
            {
                key: 'admins',
                label: 'المشرفون والأدوار',
                icon: 'admin_panel_settings',
                href:
                    can('admins.view') || !can('roles.manage')
                        ? '/admin/admins'
                        : '/admin/roles',
                permissions: [
                    'admins.view',
                    'admins.create',
                    'admins.edit',
                    'admins.delete',
                    'roles.manage',
                ],
            },
            {
                key: 'activity-log',
                label: 'سجل النشاط الميداني',
                icon: 'receipt_long',
                href: '#',
                permissions: ['activity_log.view'],
            },
        ],
    },
    {
        label: 'الإعدادات',
        items: [
            {
                key: 'settings',
                label: 'إعدادات البوابة والمنظومة',
                icon: 'tune',
                href: '/admin/settings',
                permissions: ['settings.edit'],
            },
        ],
    },
]);

const navGroups = computed(() => {
    const source = props.groups ?? defaultGroups.value;

    return source
        .map((group) => ({
            ...group,
            items: group.items.filter(canSee),
        }))
        .filter((group) => group.items.length > 0);
});

function isItemActive(item: AdminNavItem): boolean {
    if (typeof item.active === 'boolean') {
        return item.active;
    }

    return item.key === props.activeKey;
}
</script>

<template>
    <!-- Mobile Backdrop -->
    <div
        v-if="open"
        class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-[4px] lg:hidden"
        @click="emit('close')"
    />

    <!-- Admin Sidebar: 260px expanded, 72px icon rail when collapsed (RTL-logical start edge) -->
    <aside
        class="fixed start-0 top-0 z-50 flex h-screen w-[260px] flex-col justify-between border-e-[1.5px] border-sand-tint bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.02)] transition-[transform,width] duration-200 select-none lg:translate-x-0"
        :class="[
            open
                ? 'translate-x-0'
                : 'translate-x-full ltr:-translate-x-full lg:ltr:translate-x-0',
            collapsed ? 'lg:w-[72px]' : 'lg:w-[260px]',
        ]"
    >
        <!-- Desktop collapse / expand handle, straddling the inner edge -->
        <button
            type="button"
            class="absolute -end-3 top-[68px] z-10 hidden h-6 w-6 items-center justify-center rounded-full border-[1.5px] border-sand-tint bg-surface-container-lowest text-secondary shadow-xs transition-colors hover:border-survey-orange hover:text-primary lg:flex"
            :aria-label="
                collapsed ? 'توسيع القائمة الجانبية' : 'تصغير القائمة الجانبية'
            "
            :aria-expanded="!collapsed"
            :title="collapsed ? 'توسيع القائمة' : 'تصغير القائمة'"
            @click="toggle"
        >
            <span
                class="material-symbols-outlined text-[16px]"
                :class="
                    collapsed ? 'rotate-180 ltr:rotate-0' : 'ltr:rotate-180'
                "
                >chevron_right</span
            >
        </button>

        <div class="flex h-full flex-col overflow-x-hidden overflow-y-auto">
            <!-- Brand Header -->
            <div
                class="flex h-14 shrink-0 items-center justify-between border-b-[1.5px] border-sand-tint bg-surface-container-lowest px-space-md"
                :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
            >
                <div class="flex items-center gap-space-xs">
                    <span class="text-headline-sm leading-none text-primary"
                        >◆</span
                    >
                    <span
                        class="text-headline-sm font-bold tracking-tight text-on-surface"
                        :class="collapsed ? 'lg:hidden' : ''"
                        >مَسّاح</span
                    >
                </div>

                <div
                    class="flex items-center gap-space-xs"
                    :class="collapsed ? 'lg:hidden' : ''"
                >
                    <span
                        class="rounded-sm border border-outline-variant bg-primary-fixed px-space-xs py-0.5 font-mono text-label-code-sm font-semibold text-primary"
                        dir="ltr"
                    >
                        ADMIN_CONSOLE
                    </span>
                    <button
                        type="button"
                        class="flex h-8 w-8 items-center justify-center rounded text-secondary hover:bg-surface-container hover:text-on-surface lg:hidden"
                        aria-label="إغلاق القائمة"
                        @click="emit('close')"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >close</span
                        >
                    </button>
                </div>
            </div>

            <!-- Grouped Navigation -->
            <div class="flex-1 space-y-space-md px-space-xs py-space-sm">
                <div
                    v-for="(group, groupIndex) in navGroups"
                    :key="group.label"
                    class="space-y-1"
                >
                    <!-- Collapsed: the group title becomes a thin divider -->
                    <div
                        v-if="groupIndex > 0"
                        class="mx-space-sm hidden border-t-[1.5px] border-sand-tint"
                        :class="collapsed ? 'lg:block' : ''"
                    />
                    <div
                        class="px-space-sm py-1 font-mono text-label-code-sm font-semibold tracking-wider text-secondary uppercase"
                        :class="collapsed ? 'lg:hidden' : ''"
                    >
                        {{ group.label }}
                    </div>

                    <nav class="flex flex-col space-y-1">
                        <template v-for="item in group.items" :key="item.key">
                            <a
                                v-if="item.external"
                                :href="item.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center justify-between rounded px-space-sm py-2 text-body-sm text-secondary transition-colors hover:bg-surface-container hover:text-on-surface"
                                :class="collapsed ? 'lg:justify-center' : ''"
                                :title="collapsed ? item.label : undefined"
                            >
                                <span class="flex items-center gap-space-xs">
                                    <span
                                        class="material-symbols-outlined text-[20px]"
                                        >{{ item.icon }}</span
                                    >
                                    <span
                                        :class="collapsed ? 'lg:hidden' : ''"
                                        >{{ item.label }}</span
                                    >
                                </span>
                                <span
                                    class="material-symbols-outlined text-[16px] text-secondary"
                                    :class="collapsed ? 'lg:hidden' : ''"
                                    >open_in_new</span
                                >
                            </a>

                            <Link
                                v-else
                                :href="item.href"
                                :aria-current="
                                    isItemActive(item) ? 'page' : undefined
                                "
                                class="flex items-center justify-between rounded px-space-sm py-2 text-body-sm transition-colors"
                                :class="[
                                    isItemActive(item)
                                        ? 'border-s-[3px] border-survey-orange bg-primary-fixed font-bold text-primary shadow-xs'
                                        : 'text-secondary hover:bg-surface-container hover:text-on-surface',
                                    collapsed ? 'lg:justify-center' : '',
                                ]"
                                :title="
                                    collapsed
                                        ? item.badge !== undefined
                                            ? `${item.label} (${item.badge})`
                                            : item.label
                                        : undefined
                                "
                                @click="emit('close')"
                            >
                                <span class="flex items-center gap-space-xs">
                                    <span
                                        class="material-symbols-outlined text-[20px]"
                                        >{{ item.icon }}</span
                                    >
                                    <span
                                        :class="collapsed ? 'lg:hidden' : ''"
                                        >{{ item.label }}</span
                                    >
                                </span>

                                <span
                                    v-if="item.badge !== undefined"
                                    class="rounded-full px-space-xs py-0.5 font-mono text-label-code-sm font-bold"
                                    :class="[
                                        item.badgeVariant === 'orange'
                                            ? 'bg-survey-orange text-on-primary'
                                            : 'bg-surface-variant text-secondary',
                                        collapsed ? 'lg:hidden' : '',
                                    ]"
                                    dir="ltr"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </template>
                    </nav>
                </div>
            </div>

            <!-- Admin Profile Strip -->
            <div
                class="shrink-0 border-t-[1.5px] border-sand-tint bg-surface-container-low p-space-sm"
            >
                <div
                    class="flex items-center justify-between gap-space-xs"
                    :class="collapsed ? 'lg:flex-col lg:justify-center' : ''"
                >
                    <div class="flex min-w-0 items-center gap-space-xs">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-outline-variant bg-primary font-mono text-label-code-md font-bold text-on-primary shadow-xs"
                            :title="
                                collapsed
                                    ? `${adminName} · ${adminRole}`
                                    : undefined
                            "
                        >
                            {{ adminInitials }}
                        </div>
                        <div
                            class="flex min-w-0 flex-col"
                            :class="collapsed ? 'lg:hidden' : ''"
                        >
                            <span
                                class="truncate text-body-sm leading-tight font-bold text-on-surface"
                            >
                                {{ adminName }}
                            </span>
                            <span
                                class="truncate font-mono text-label-code-sm font-semibold tracking-wide text-primary"
                                dir="ltr"
                            >
                                {{ adminRole }}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="rounded p-1.5 text-secondary transition-colors hover:bg-surface-container-high hover:text-on-surface"
                        title="تسجيل الخروج"
                        aria-label="تسجيل الخروج"
                        @click="emit('logout')"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >logout</span
                        >
                    </button>
                </div>
            </div>
        </div>
    </aside>
</template>
