<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BrandFormDrawer from '@/Components/Admin/Brands/BrandFormDrawer.vue';
import BrandTableRow from '@/Components/Admin/Brands/BrandTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { useBrandFilters } from '@/Composables/useBrandFilters';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { BrandItem } from '@/types';

const props = defineProps<{
    brands: BrandItem[];
}>();

const page = usePage();

const { search, status, isFiltering, rows, totalCount, reset } =
    useBrandFilters(() => props.brands);

// Drawer state: `editing` is set for edit and null for add.
const drawerOpen = ref(false);
const editing = ref<BrandItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(brand: BrandItem): void {
    editing.value = brand;
    drawerOpen.value = true;
}

function toggleActive(brand: BrandItem): void {
    router.patch(
        `/admin/brands/${brand.slug}/active`,
        {},
        { preserveScroll: true },
    );
}

// Delete goes through a confirm dialog; the backend still refuses brands used by listings.
const deleteTarget = ref<BrandItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/brands/${deleteTarget.value.slug}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

// The delete rule error arrives as a validation error on the `brand` key.
const dismissedError = ref<string | null>(null);
const brandError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.brand ?? null;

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
        title="الماركات"
        active-nav="brands"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الماركات' },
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
                        الماركات
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    إدارة الماركات والعلامات التجارية للمعدات
                </p>
            </div>

            <button
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة ماركة</span>
            </button>
        </div>

        <!-- Delete error banner -->
        <div
            v-if="brandError"
            role="alert"
            class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
        >
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[20px] text-error"
                    >error</span
                >
                <span>{{ brandError }}</span>
            </div>
            <button
                type="button"
                class="text-on-error-container/70 hover:text-on-error-container"
                aria-label="إغلاق التنبيه"
                @click="dismissedError = brandError"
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
                        for="brand-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="brand-search"
                            v-model="search"
                            type="text"
                            placeholder="اسم الماركة أو الرابط..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-48">
                    <label
                        for="brand-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="brand-status"
                        v-model="status"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="all">الكل</option>
                        <option value="active">مفعّلة</option>
                        <option value="inactive">معطّلة</option>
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
                            <th scope="col" :class="headerCell">الماركة</th>
                            <th scope="col" :class="headerCell">الرابط</th>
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
                        <BrandTableRow
                            v-for="brand in rows"
                            :key="brand.id"
                            :brand="brand"
                            @edit="openEdit(brand)"
                            @toggle-active="toggleActive(brand)"
                            @remove="deleteTarget = brand"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center">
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
                                                : 'لا توجد ماركات'
                                        }}
                                    </p>
                                    <p class="text-body-sm">
                                        {{
                                            isFiltering
                                                ? 'جرّب تعديل البحث أو مسح الفلاتر.'
                                                : 'ابدأ بإضافة أول ماركة للمعدات.'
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
                <span>إجمالي الماركات: {{ totalCount }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <BrandFormDrawer
            :open="drawerOpen"
            :brand="editing"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف الماركة"
            :message="`سيتم حذف الماركة «${deleteTarget?.name ?? ''}» نهائياً. لا يمكن التراجع عن هذا الإجراء.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
