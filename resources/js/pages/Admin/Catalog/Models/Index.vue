<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ModelFormDrawer from '@/Components/Admin/Models/ModelFormDrawer.vue';
import ModelTableRow from '@/Components/Admin/Models/ModelTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { EquipmentModelItem, EquipmentModelOptions } from '@/types';

const props = defineProps<{
    models: EquipmentModelItem[];
    options: EquipmentModelOptions;
}>();

const page = usePage();
const { can } = usePermissions();

// WHY: The list is small, so filtering happens in the browser with no extra requests.
const search = ref('');
const brandId = ref<number | ''>('');
const status = ref<'all' | 'active' | 'inactive'>('all');

const isFiltering = computed(
    () =>
        search.value.trim() !== '' ||
        brandId.value !== '' ||
        status.value !== 'all',
);

const rows = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.models.filter((model) => {
        const matchesSearch =
            term === '' ||
            model.name.toLowerCase().includes(term) ||
            model.slug.toLowerCase().includes(term) ||
            model.brand_name.toLowerCase().includes(term);
        const matchesBrand =
            brandId.value === '' || model.brand_id === brandId.value;
        const matchesStatus =
            status.value === 'all' ||
            (status.value === 'active') === model.is_active;

        return matchesSearch && matchesBrand && matchesStatus;
    });
});

function reset(): void {
    search.value = '';
    brandId.value = '';
    status.value = 'all';
}

// Drawer state: `editing` is set for edit and null for add.
const drawerOpen = ref(false);
const editing = ref<EquipmentModelItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(model: EquipmentModelItem): void {
    editing.value = model;
    drawerOpen.value = true;
}

function toggleActive(model: EquipmentModelItem): void {
    router.patch(
        `/admin/models/${model.slug}/active`,
        {},
        { preserveScroll: true },
    );
}

// Delete goes through a confirm dialog; the backend still refuses models used by listings.
const deleteTarget = ref<EquipmentModelItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/models/${deleteTarget.value.slug}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

// The delete rule error arrives as a validation error on the `model` key.
const dismissedError = ref<string | null>(null);
const modelError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.model ?? null;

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
        title="الموديلات"
        active-nav="models"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الموديلات' },
        ]"
        @logout="handleLogout"
    >
        <!-- Page header -->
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
                        الموديلات
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    موديلات المعدات التابعة لكل ماركة وتصنيف
                </p>
            </div>

            <button
                v-if="can('models.create')"
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة موديل</span>
            </button>
        </div>

        <!-- Delete error banner -->
        <div
            v-if="modelError"
            role="alert"
            class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
        >
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[20px] text-error"
                    >error</span
                >
                <span>{{ modelError }}</span>
            </div>
            <button
                type="button"
                class="text-on-error-container/70 hover:text-on-error-container"
                aria-label="إغلاق التنبيه"
                @click="dismissedError = modelError"
            >
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- Filters -->
        <div
            class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
        >
            <form class="flex flex-wrap items-end gap-3" @submit.prevent>
                <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                    <label
                        for="model-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="model-search"
                            v-model="search"
                            type="text"
                            placeholder="اسم الموديل أو الماركة..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-52">
                    <label
                        for="model-brand-filter"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الماركة</label
                    >
                    <select
                        id="model-brand-filter"
                        v-model="brandId"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="">كل الماركات</option>
                        <option
                            v-for="brand in options.brands"
                            :key="brand.id"
                            :value="brand.id"
                        >
                            {{ brand.name }}
                        </option>
                    </select>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-44">
                    <label
                        for="model-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="model-status"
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

        <!-- Table -->
        <div
            class="w-full overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-xs"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-start">
                    <thead>
                        <tr
                            class="border-b border-sand-tint bg-surface-container-low"
                        >
                            <th scope="col" :class="headerCell">الموديل</th>
                            <th scope="col" :class="headerCell">الماركة</th>
                            <th scope="col" :class="headerCell">التصنيف</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الإعلانات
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
                        <ModelTableRow
                            v-for="model in rows"
                            :key="model.id"
                            :model="model"
                            @edit="openEdit(model)"
                            @toggle-active="toggleActive(model)"
                            @remove="deleteTarget = model"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >deployed_code</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        {{
                                            isFiltering
                                                ? 'لا توجد نتائج مطابقة'
                                                : 'لا توجد موديلات'
                                        }}
                                    </p>
                                    <p class="text-body-sm">
                                        {{
                                            isFiltering
                                                ? 'جرّب تعديل البحث أو مسح الفلاتر.'
                                                : 'ابدأ بإضافة أول موديل للمعدات.'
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
                <span>إجمالي الموديلات: {{ models.length }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <ModelFormDrawer
            :open="drawerOpen"
            :options="options"
            :model="editing"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف الموديل"
            :message="`سيتم حذف الموديل «${deleteTarget?.name ?? ''}» نهائياً. لا يمكن التراجع عن هذا الإجراء.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
