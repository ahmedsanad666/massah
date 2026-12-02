<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ListingFilterBar from '@/Components/Admin/Listings/ListingFilterBar.vue';
import ListingStatusDialog from '@/Components/Admin/Listings/ListingStatusDialog.vue';
import ListingTableRow from '@/Components/Admin/Listings/ListingTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import AppPagination from '@/Components/Shared/AppPagination.vue';
import { useListingFilters } from '@/Composables/useListingFilters';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatNumber } from '@/lib/format';
import type {
    ListingFilters,
    ListingItem,
    ListingOptions,
    PaginatedResource,
} from '@/types';

const props = defineProps<{
    listings: PaginatedResource<ListingItem>;
    filters: ListingFilters;
    options: ListingOptions;
}>();

const { can } = usePermissions();

const { state, loading, isFiltering, reset } = useListingFilters(
    props.filters,
    '/admin/listings',
);

const rows = computed(() => props.listings.data);
const meta = computed(() => props.listings.meta);

const rangeText = computed(() => {
    const { from, to, total } = meta.value;

    if (from === null || to === null) {
        return `الإجمالي: ${formatNumber(total)}`;
    }

    return `عرض ${formatNumber(from)}–${formatNumber(to)} من ${formatNumber(total)}`;
});

// Status dialog: opened from a row, the listing is kept so the dialog can read its current status.
const statusTarget = ref<ListingItem | null>(null);

// Delete is a soft delete, so it can be undone from the "deleted" filter.
const deleteTarget = ref<ListingItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/listings/${deleteTarget.value.public_id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

function restore(listing: ListingItem): void {
    router.post(
        `/admin/listings/${listing.public_id}/restore`,
        {},
        { preserveScroll: true },
    );
}

function handleLogout(): void {
    router.post('/admin/logout');
}

const headerCell =
    'px-5 py-3.5 text-start text-label-code-lg font-bold tracking-wider text-ink-muted uppercase';
</script>

<template>
    <AdminLayout
        title="الإعلانات والمعدات"
        active-nav="listings"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الإعلانات والمعدات' },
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
                        الإعلانات والمعدات
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    مراجعة عروض وطلبات المعدات وإدارة حالتها
                </p>
            </div>

            <Link
                v-if="can('listings.create')"
                href="/admin/listings/create"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة إعلان</span>
            </Link>
        </div>

        <!-- Filters -->
        <ListingFilterBar
            v-model="state"
            :options="options"
            :is-filtering="isFiltering"
            @reset="reset"
        />

        <!-- Table -->
        <div
            class="w-full overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-xs"
        >
            <div
                class="overflow-x-auto transition-opacity duration-150"
                :class="{ 'pointer-events-none opacity-60': loading }"
                :aria-busy="loading"
            >
                <table class="w-full border-collapse text-start">
                    <thead>
                        <tr
                            class="border-b border-sand-tint bg-surface-container-low"
                        >
                            <th scope="col" :class="headerCell">الإعلان</th>
                            <th scope="col" :class="headerCell">المالك</th>
                            <th scope="col" :class="headerCell">النوع</th>
                            <th scope="col" :class="headerCell">التصنيف</th>
                            <th scope="col" :class="headerCell">المحافظة</th>
                            <th scope="col" :class="headerCell">الحالة</th>
                            <th scope="col" :class="headerCell">التاريخ</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الإجراءات
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-tint">
                        <ListingTableRow
                            v-for="listing in rows"
                            :key="listing.public_id"
                            :listing="listing"
                            @status="statusTarget = listing"
                            @remove="deleteTarget = listing"
                            @restore="restore(listing)"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >precision_manufacturing</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        {{
                                            isFiltering
                                                ? 'لا توجد نتائج مطابقة'
                                                : 'لا توجد إعلانات'
                                        }}
                                    </p>
                                    <p class="text-body-sm">
                                        {{
                                            isFiltering
                                                ? 'جرّب تعديل البحث أو مسح الفلاتر.'
                                                : 'ستظهر هنا الإعلانات فور إضافتها.'
                                        }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-sand-tint bg-surface-container-low px-5 py-3 text-body-sm text-ink-muted md:flex-row"
            >
                <span>{{ rangeText }}</span>
                <AppPagination
                    :links="meta.links"
                    :only="['listings', 'filters']"
                />
            </div>
        </div>

        <ListingStatusDialog
            :open="statusTarget !== null"
            :listing="statusTarget"
            @close="statusTarget = null"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف الإعلان"
            :message="`سيتم حذف الإعلان «${deleteTarget?.title ?? ''}» وإخفاؤه من الموقع. يمكنك استعادته لاحقاً من فلتر «المحذوفة فقط».`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
