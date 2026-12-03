<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import OrganizationTypeFormDrawer from '@/Components/Admin/OrganizationTypes/OrganizationTypeFormDrawer.vue';
import OrganizationTypeTableRow from '@/Components/Admin/OrganizationTypes/OrganizationTypeTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { useOrganizationTypeFilters } from '@/Composables/useOrganizationTypeFilters';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { OrganizationTypeItem } from '@/types';

const props = defineProps<{
    organizationTypes: OrganizationTypeItem[];
}>();

const page = usePage();
const { can } = usePermissions();
const canCreate = computed(() => can('organization_types.create'));
const canEdit = computed(() => can('organization_types.edit'));
const canDelete = computed(() => can('organization_types.delete'));

const { search, status, isFiltering, rows, totalCount, reset } =
    useOrganizationTypeFilters(() => props.organizationTypes);

const drawerOpen = ref(false);
const editing = ref<OrganizationTypeItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(type: OrganizationTypeItem): void {
    editing.value = type;
    drawerOpen.value = true;
}

const activeTarget = ref<OrganizationTypeItem | null>(null);
const toggling = ref(false);

function requestToggle(type: OrganizationTypeItem): void {
    if (type.is_active) {
        activeTarget.value = type;

        return;
    }

    patchActive(type);
}

function confirmDeactivate(): void {
    if (!activeTarget.value) {
        return;
    }

    patchActive(activeTarget.value);
}

function patchActive(type: OrganizationTypeItem): void {
    toggling.value = true;
    router.patch(
        `/admin/organization-types/${type.slug}/active`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                toggling.value = false;
                activeTarget.value = null;
            },
        },
    );
}

const deleteTarget = ref<OrganizationTypeItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/organization-types/${deleteTarget.value.slug}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const dismissedError = ref<string | null>(null);
const typeError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.organization_type ?? null;

    return message && message !== dismissedError.value ? message : null;
});

function handleLogout(): void {
    router.post('/admin/logout');
}

const fieldClasses =
    'h-11 w-full rounded border-[1.5px] border-sand-tint bg-surface px-3.5 text-body-sm text-ink transition-colors focus:border-survey-orange focus:outline-none';
const headerCell =
    'px-5 py-3.5 text-start text-label-code-lg font-bold tracking-wider text-ink-muted uppercase';
</script>

<template>
    <AdminLayout
        title="أنواع الشركاء والمكاتب"
        active-nav="organization-types"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'أنواع الشركاء والمكاتب' },
        ]"
        @logout="handleLogout"
    >
        <div
            class="flex flex-col justify-between gap-space-md sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span
                        class="text-[22px] leading-none font-bold text-survey-orange"
                        >◆</span
                    >
                    <h1
                        class="text-headline-md leading-tight font-semibold tracking-tight text-ink"
                    >
                        أنواع الشركاء والمكاتب
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    الأنواع التي يختارها المكتب أو الشركة عند إنشاء الحساب
                </p>
            </div>

            <button
                v-if="canCreate"
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة نوع</span>
            </button>
        </div>

        <div
            v-if="typeError"
            role="alert"
            class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
        >
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[20px] text-error"
                    >error</span
                >
                <span>{{ typeError }}</span>
            </div>
            <button
                type="button"
                class="text-on-error-container/70 hover:text-on-error-container"
                aria-label="إغلاق التنبيه"
                @click="dismissedError = typeError"
            >
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div
            class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
        >
            <form class="flex flex-wrap items-end gap-3" @submit.prevent>
                <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                    <label
                        for="organization-type-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="organization-type-search"
                            v-model="search"
                            type="text"
                            placeholder="الاسم أو الرابط..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-48">
                    <label
                        for="organization-type-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="organization-type-status"
                        v-model="status"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="all">الكل</option>
                        <option value="active">مفعّل</option>
                        <option value="inactive">معطّل</option>
                    </select>
                </div>

                <button
                    type="button"
                    class="flex h-11 items-center gap-1.5 rounded-md px-4 text-body-sm font-medium text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                    @click="reset"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >refresh</span
                    >
                    <span>مسح الفلاتر</span>
                </button>
            </form>
        </div>

        <div
            class="w-full overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-xs"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-start">
                    <thead>
                        <tr
                            class="border-b border-sand-tint bg-surface-container-low"
                        >
                            <th scope="col" :class="headerCell">
                                الاسم بالعربية
                            </th>
                            <th scope="col" :class="headerCell">
                                الاسم بالإنجليزية
                            </th>
                            <th scope="col" :class="headerCell">الرابط</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الحسابات
                            </th>
                            <th scope="col" :class="headerCell">الحالة</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الإجراءات
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-tint">
                        <OrganizationTypeTableRow
                            v-for="type in rows"
                            :key="type.slug"
                            :organization-type="type"
                            :can-edit="canEdit"
                            :can-delete="canDelete"
                            @edit="openEdit(type)"
                            @toggle-active="requestToggle(type)"
                            @remove="deleteTarget = type"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >corporate_fare</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        {{
                                            isFiltering
                                                ? 'لا توجد نتائج مطابقة'
                                                : 'لا توجد أنواع'
                                        }}
                                    </p>
                                    <p class="text-body-sm">
                                        {{
                                            isFiltering
                                                ? 'جرّب تعديل البحث أو مسح الفلاتر.'
                                                : 'ابدأ بإضافة أول نوع.'
                                        }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex items-center justify-between border-t border-sand-tint bg-surface-container-low px-5 py-3 text-body-sm text-ink-muted"
            >
                <span>إجمالي الأنواع: {{ totalCount }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <OrganizationTypeFormDrawer
            :open="drawerOpen"
            :organization-type="editing"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="activeTarget !== null"
            title="تعطيل النوع"
            :message="`لن يظهر النوع «${activeTarget?.name_ar ?? ''}» عند تسجيل حساب جديد. الحسابات الحالية تبقى كما هي.`"
            confirm-label="تعطيل"
            :processing="toggling"
            @confirm="confirmDeactivate"
            @cancel="activeTarget = null"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف النوع"
            :message="`سيتم حذف النوع «${deleteTarget?.name_ar ?? ''}» نهائياً. لا يمكن التراجع عن هذا الإجراء.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
