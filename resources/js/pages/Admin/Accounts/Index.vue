<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppPagination from '@/Components/Shared/AppPagination.vue';
import { useAccountFilters } from '@/Composables/useAccountFilters';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatNumber } from '@/lib/format';
import type {
    AccountFilters,
    AccountListItem,
    PaginatedResource,
} from '@/types';

const props = defineProps<{
    accounts: PaginatedResource<AccountListItem>;
    filters: AccountFilters;
}>();

const { state, isFiltering, reset } = useAccountFilters(
    props.filters,
    '/admin/accounts',
);

const rows = computed(() => props.accounts.data);
const meta = computed(() => props.accounts.meta);

const rangeText = computed(() => {
    const { from, to, total } = meta.value;

    if (from === null || to === null) {
        return `الإجمالي: ${formatNumber(total)}`;
    }

    return `عرض ${formatNumber(from)}–${formatNumber(to)} من ${formatNumber(total)}`;
});

const typeLabels: Record<AccountListItem['account_type'], string> = {
    individual: 'فرد',
    organization: 'مكتب',
};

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
        title="الحسابات المسجلة"
        active-nav="accounts"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الحسابات المسجلة' },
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
                    الحسابات المسجلة
                </h1>
            </div>
            <p class="text-body-sm text-ink-muted">
                المهندسون والمكاتب المسجّلة. التوثيق شارة، والإيقاف يمنع الدخول
                ونشر إعلان جديد.
            </p>
        </div>

        <div
            class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
        >
            <form class="flex flex-wrap items-end gap-3" @submit.prevent>
                <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                    <label
                        for="account-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                            >search</span
                        >
                        <input
                            id="account-search"
                            v-model="state.search"
                            type="text"
                            placeholder="الاسم أو البريد الإلكتروني..."
                            :class="[fieldClasses, 'ps-11']"
                        />
                    </div>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-40">
                    <label
                        for="account-type"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >النوع</label
                    >
                    <select
                        id="account-type"
                        v-model="state.account_type"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="">الكل</option>
                        <option value="individual">فرد</option>
                        <option value="organization">مكتب</option>
                    </select>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-40">
                    <label
                        for="account-verified"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >التوثيق</label
                    >
                    <select
                        id="account-verified"
                        v-model="state.verified"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="">الكل</option>
                        <option value="yes">موثّق</option>
                        <option value="no">غير موثّق</option>
                    </select>
                </div>

                <div class="flex w-full flex-col gap-1.5 sm:w-40">
                    <label
                        for="account-active"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="account-active"
                        v-model="state.active"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="">الكل</option>
                        <option value="active">مفعّل</option>
                        <option value="inactive">موقوف</option>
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
                            <th scope="col" :class="headerCell">الحساب</th>
                            <th scope="col" :class="headerCell">النوع</th>
                            <th scope="col" :class="headerCell">المحافظة</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الإعلانات
                            </th>
                            <th scope="col" :class="headerCell">التوثيق</th>
                            <th scope="col" :class="headerCell">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-tint">
                        <tr
                            v-for="account in rows"
                            :key="account.public_id"
                            class="transition-colors duration-150 hover:bg-surface-container-low"
                        >
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="`/admin/accounts/${account.public_id}`"
                                    class="flex flex-col gap-0.5"
                                >
                                    <span
                                        class="text-body-md font-semibold text-ink hover:text-survey-orange"
                                    >
                                        {{ account.display_name }}
                                    </span>
                                    <span
                                        class="font-mono text-label-code-md text-ink-muted"
                                        dir="ltr"
                                    >
                                        {{ account.email }}
                                    </span>
                                </Link>
                            </td>
                            <td class="px-5 py-3.5 text-body-sm text-ink">
                                {{ typeLabels[account.account_type] }}
                            </td>
                            <td class="px-5 py-3.5 text-body-sm text-ink-muted">
                                {{ account.governorate_name ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span
                                    class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
                                >
                                    {{ formatNumber(account.listings_count) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                                    :class="
                                        account.verified_at
                                            ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                                            : 'border-sand-tint bg-surface-container text-ink-muted'
                                    "
                                >
                                    <span
                                        class="material-symbols-outlined text-[14px]"
                                        >{{
                                            account.verified_at
                                                ? 'verified'
                                                : 'verified_off'
                                        }}</span
                                    >
                                    {{
                                        account.verified_at
                                            ? 'موثّق'
                                            : 'غير موثّق'
                                    }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                                    :class="
                                        account.is_active
                                            ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                                            : 'border-sand-tint bg-surface-container text-ink-muted'
                                    "
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="
                                            account.is_active
                                                ? 'bg-verified-green'
                                                : 'bg-outline'
                                        "
                                    />
                                    {{ account.is_active ? 'مفعّل' : 'موقوف' }}
                                </span>
                            </td>
                        </tr>

                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div
                                    class="flex flex-col items-center gap-2 text-ink-muted"
                                >
                                    <span
                                        class="material-symbols-outlined text-[36px] text-outline-variant"
                                        >group</span
                                    >
                                    <p
                                        class="text-body-md font-semibold text-ink"
                                    >
                                        {{
                                            isFiltering
                                                ? 'لا توجد نتائج مطابقة'
                                                : 'لا توجد حسابات'
                                        }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-sand-tint bg-surface-container-low px-5 py-3 sm:flex-row"
            >
                <span class="text-body-sm text-ink-muted">{{ rangeText }}</span>
                <AppPagination
                    :links="meta.links"
                    :only="['accounts', 'filters']"
                />
            </div>
        </div>
    </AdminLayout>
</template>
