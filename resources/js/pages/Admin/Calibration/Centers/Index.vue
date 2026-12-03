<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CalibrationCenterFormDrawer from '@/Components/Admin/Calibration/CalibrationCenterFormDrawer.vue';
import CalibrationCenterTableRow from '@/Components/Admin/Calibration/CalibrationCenterTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { CalibrationCenterItem, CalibrationCenterOptions } from '@/types';

const props = defineProps<{
    centers: CalibrationCenterItem[];
    options: CalibrationCenterOptions;
}>();

const { can } = usePermissions();

// WHY: The list is small, so filtering happens in the browser with no extra requests.
const search = ref('');
const governorateId = ref<number | ''>('');
const status = ref<'all' | 'active' | 'inactive'>('all');

const isFiltering = computed(
    () =>
        search.value.trim() !== '' ||
        governorateId.value !== '' ||
        status.value !== 'all',
);

const rows = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.centers.filter((center) => {
        const matchesSearch =
            term === '' ||
            center.name_ar.toLowerCase().includes(term) ||
            center.name_en.toLowerCase().includes(term);
        const matchesGovernorate =
            governorateId.value === '' ||
            center.governorate_id === governorateId.value;
        const matchesStatus =
            status.value === 'all' ||
            (status.value === 'active') === center.is_active;

        return matchesSearch && matchesGovernorate && matchesStatus;
    });
});

function reset(): void {
    search.value = '';
    governorateId.value = '';
    status.value = 'all';
}

// Drawer state: `editing` is set for edit and null for add.
const drawerOpen = ref(false);
const editing = ref<CalibrationCenterItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(center: CalibrationCenterItem): void {
    editing.value = center;
    drawerOpen.value = true;
}

function toggleActive(center: CalibrationCenterItem): void {
    router.patch(
        `/admin/calibration-centers/${center.public_id}/active`,
        {},
        { preserveScroll: true },
    );
}

const deleteTarget = ref<CalibrationCenterItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        `/admin/calibration-centers/${deleteTarget.value.public_id}`,
        {
            preserveScroll: true,
            onFinish: () => {
                deleting.value = false;
                deleteTarget.value = null;
            },
        },
    );
}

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
        title="مراكز المعايرة"
        active-nav="calibration-centers"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'مراكز المعايرة' },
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
                        مراكز المعايرة
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    دليل مراكز معايرة أجهزة المساحة المعتمدة
                </p>
            </div>

            <button
                v-if="can('calibration_centers.create')"
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة مركز</span>
            </button>
        </div>

        <!-- Filters -->
        <div
            class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
        >
            <form class="flex flex-wrap items-end gap-3" @submit.prevent>
                <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                    <label
                        for="center-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="center-search"
                            v-model="search"
                            type="text"
                            placeholder="اسم المركز..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-52">
                    <label
                        for="center-governorate-filter"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >المحافظة</label
                    >
                    <select
                        id="center-governorate-filter"
                        v-model="governorateId"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="">كل المحافظات</option>
                        <option
                            v-for="governorate in options.governorates"
                            :key="governorate.id"
                            :value="governorate.id"
                        >
                            {{ governorate.name_ar }}
                        </option>
                    </select>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-44">
                    <label
                        for="center-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="center-status"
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
                            <th scope="col" :class="headerCell">المركز</th>
                            <th scope="col" :class="headerCell">المحافظة</th>
                            <th scope="col" :class="headerCell">الهاتف</th>
                            <th scope="col" :class="headerCell">الاعتماد</th>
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
                        <CalibrationCenterTableRow
                            v-for="center in rows"
                            :key="center.public_id"
                            :center="center"
                            @edit="openEdit(center)"
                            @toggle-active="toggleActive(center)"
                            @remove="deleteTarget = center"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >verified</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        {{
                                            isFiltering
                                                ? 'لا توجد نتائج مطابقة'
                                                : 'لا توجد مراكز معايرة'
                                        }}
                                    </p>
                                    <p class="text-body-sm">
                                        {{
                                            isFiltering
                                                ? 'جرّب تعديل البحث أو مسح الفلاتر.'
                                                : 'ابدأ بإضافة أول مركز معايرة.'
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
                <span>إجمالي المراكز: {{ centers.length }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <CalibrationCenterFormDrawer
            :open="drawerOpen"
            :options="options"
            :center="editing"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف مركز المعايرة"
            :message="`سيتم حذف المركز «${deleteTarget?.name_ar ?? ''}» نهائياً. لا يمكن التراجع عن هذا الإجراء.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
