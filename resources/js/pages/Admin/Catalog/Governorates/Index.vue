<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import GovernorateFormDrawer from '@/Components/Admin/Governorates/GovernorateFormDrawer.vue';
import GovernorateTableRow from '@/Components/Admin/Governorates/GovernorateTableRow.vue';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { GovernorateItem } from '@/types';

const props = defineProps<{
    governorates: GovernorateItem[];
}>();

const { can } = usePermissions();
const canEdit = computed(() => can('governorates.edit'));

const search = ref('');
const status = ref<'all' | 'active' | 'inactive'>('all');

const isFiltering = computed(
    () => search.value.trim() !== '' || status.value !== 'all',
);

const rows = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.governorates.filter((governorate) => {
        const matchesSearch =
            term === '' ||
            governorate.name_ar.toLowerCase().includes(term) ||
            governorate.name_en.toLowerCase().includes(term) ||
            governorate.slug.toLowerCase().includes(term);
        const matchesStatus =
            status.value === 'all' ||
            (status.value === 'active') === governorate.is_active;

        return matchesSearch && matchesStatus;
    });
});

function reset(): void {
    search.value = '';
    status.value = 'all';
}

const drawerOpen = ref(false);
const editing = ref<GovernorateItem | null>(null);

function openEdit(governorate: GovernorateItem): void {
    editing.value = governorate;
    drawerOpen.value = true;
}

function toggleActive(governorate: GovernorateItem): void {
    router.patch(
        `/admin/governorates/${governorate.slug}/active`,
        {},
        { preserveScroll: true },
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
        title="المحافظات ومواقع العمل"
        active-nav="governorates"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'المحافظات ومواقع العمل' },
        ]"
        @logout="handleLogout"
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
                    المحافظات ومواقع العمل
                </h1>
            </div>
            <p class="text-body-sm text-ink-muted">
                محافظات مصر الـ 27. التعطيل يخفيها من قوائم الاختيار الجديدة.
            </p>
        </div>

        <div
            class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
        >
            <form class="flex flex-wrap items-end gap-3" @submit.prevent>
                <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                    <label
                        for="governorate-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="governorate-search"
                            v-model="search"
                            type="text"
                            placeholder="اسم المحافظة..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-44">
                    <label
                        for="governorate-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="governorate-status"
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

        <div
            class="w-full overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-xs"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-start">
                    <thead>
                        <tr
                            class="border-b border-sand-tint bg-surface-container-low"
                        >
                            <th scope="col" :class="headerCell">المحافظة</th>
                            <th scope="col" :class="headerCell">
                                الاسم بالإنجليزية
                            </th>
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
                        <GovernorateTableRow
                            v-for="governorate in rows"
                            :key="governorate.id"
                            :governorate="governorate"
                            :can-edit="canEdit"
                            @edit="openEdit(governorate)"
                            @toggle-active="toggleActive(governorate)"
                        />

                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >map</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        لا توجد نتائج مطابقة
                                    </p>
                                    <p class="text-body-sm">
                                        جرّب تعديل البحث أو مسح الفلاتر.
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
                <span>إجمالي المحافظات: {{ governorates.length }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <GovernorateFormDrawer
            :open="drawerOpen"
            :governorate="editing"
            @close="drawerOpen = false"
        />
    </AdminLayout>
</template>
