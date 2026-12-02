<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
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

const page = usePage();
const admin = computed(() => page.props.auth.admin);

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
                href: '#',
                badge: props.listingsCount,
                badgeVariant: 'orange',
            },
            {
                key: 'categories',
                label: 'التصنيفات الهندسية',
                icon: 'category',
                href: '/admin/categories',
            },
            {
                key: 'brands',
                label: 'الماركات',
                icon: 'verified',
                href: '/admin/brands',
            },
            {
                key: 'governorates',
                label: 'المحافظات ومواقع العمل',
                icon: 'map',
                href: '#',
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
                href: '#',
                badge: props.accountsCount,
                badgeVariant: 'muted',
            },
            {
                key: 'organization-types',
                label: 'أنواع الشركاء والمكاتب',
                icon: 'corporate_fare',
                href: '#',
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
                href: '#',
            },
            {
                key: 'activity-log',
                label: 'سجل النشاط الميداني',
                icon: 'receipt_long',
                href: '#',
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
            },
        ],
    },
]);

const navGroups = computed(() => props.groups ?? defaultGroups.value);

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

    <!-- Fixed 260px Admin Sidebar (RTL-logical start edge) -->
    <aside
        class="fixed start-0 top-0 z-50 flex h-screen w-[260px] flex-col justify-between border-e-[1.5px] border-sand-tint bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.02)] transition-transform duration-200 select-none lg:translate-x-0"
        :class="
            open
                ? 'translate-x-0'
                : 'translate-x-full ltr:-translate-x-full lg:ltr:translate-x-0'
        "
    >
        <div class="flex h-full flex-col overflow-y-auto">
            <!-- Brand Header -->
            <div
                class="flex h-14 shrink-0 items-center justify-between border-b-[1.5px] border-sand-tint bg-surface-container-lowest px-space-md"
            >
                <div class="flex items-center gap-space-xs">
                    <span class="text-headline-sm leading-none text-primary"
                        >◆</span
                    >
                    <span
                        class="text-headline-sm font-bold tracking-tight text-on-surface"
                        >مَسّاح</span
                    >
                </div>

                <div class="flex items-center gap-space-xs">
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
                    v-for="group in navGroups"
                    :key="group.label"
                    class="space-y-1"
                >
                    <div
                        class="px-space-sm py-1 font-mono text-label-code-sm font-semibold tracking-wider text-secondary uppercase"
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
                            >
                                <span class="flex items-center gap-space-xs">
                                    <span
                                        class="material-symbols-outlined text-[20px]"
                                        >{{ item.icon }}</span
                                    >
                                    <span>{{ item.label }}</span>
                                </span>
                                <span
                                    class="material-symbols-outlined text-[16px] text-secondary"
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
                                :class="
                                    isItemActive(item)
                                        ? 'border-s-[3px] border-survey-orange bg-primary-fixed font-bold text-primary shadow-xs'
                                        : 'text-secondary hover:bg-surface-container hover:text-on-surface'
                                "
                                @click="emit('close')"
                            >
                                <span class="flex items-center gap-space-xs">
                                    <span
                                        class="material-symbols-outlined text-[20px]"
                                        >{{ item.icon }}</span
                                    >
                                    <span>{{ item.label }}</span>
                                </span>

                                <span
                                    v-if="item.badge !== undefined"
                                    class="rounded-full px-space-xs py-0.5 font-mono text-label-code-sm font-bold"
                                    :class="
                                        item.badgeVariant === 'orange'
                                            ? 'bg-survey-orange text-on-primary'
                                            : 'bg-surface-variant text-secondary'
                                    "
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
                <div class="flex items-center justify-between gap-space-xs">
                    <div class="flex min-w-0 items-center gap-space-xs">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-outline-variant bg-primary font-mono text-label-code-md font-bold text-on-primary shadow-xs"
                        >
                            {{ adminInitials }}
                        </div>
                        <div class="flex min-w-0 flex-col">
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
