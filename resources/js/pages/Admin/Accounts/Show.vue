<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDate, formatNumber } from '@/lib/format';
import type { AccountDetail } from '@/types';

const props = defineProps<{
    account: AccountDetail;
}>();

const { can } = usePermissions();

const confirming = ref(false);
const processing = ref(false);

const typeLabel = computed(() =>
    props.account.account_type === 'organization' ? 'مكتب' : 'فرد',
);

function verify(): void {
    router.patch(
        `/admin/accounts/${props.account.public_id}/verify`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function unverify(): void {
    router.patch(
        `/admin/accounts/${props.account.public_id}/unverify`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function confirmActive(): void {
    processing.value = true;
    router.patch(
        `/admin/accounts/${props.account.public_id}/active`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                confirming.value = false;
            },
        },
    );
}

function handleLogout(): void {
    router.post('/admin/logout');
}

const rows = computed<{ label: string; value: string }[]>(() => [
    { label: 'البريد الإلكتروني', value: props.account.email },
    { label: 'النوع', value: typeLabel.value },
    { label: 'المحافظة', value: props.account.governorate_name ?? '—' },
    {
        label: 'المسمى',
        value:
            props.account.professional_title ??
            props.account.organization_type_name ??
            '—',
    },
    { label: 'واتساب', value: props.account.whatsapp_number ?? '—' },
    { label: 'العنوان', value: props.account.address_text ?? '—' },
    { label: 'الموقع', value: props.account.website_url ?? '—' },
    { label: 'نبذة', value: props.account.about ?? '—' },
    {
        label: 'تأكيد البريد',
        value: formatDate(props.account.email_verified_at, { withYear: true }),
    },
    {
        label: 'آخر دخول',
        value: formatDate(props.account.last_login_at, {
            withTime: true,
            withYear: true,
        }),
    },
    {
        label: 'تاريخ التسجيل',
        value: formatDate(props.account.created_at, { withYear: true }),
    },
    {
        label: 'الإعلانات',
        value: formatNumber(props.account.listings_count),
    },
]);
</script>

<template>
    <AdminLayout
        title="الحساب"
        active-nav="accounts"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الحسابات المسجلة', href: '/admin/accounts' },
            { label: account.display_name },
        ]"
        @logout="handleLogout"
    >
        <div
            class="flex flex-col justify-between gap-space-md sm:flex-row sm:items-start"
        >
            <div class="space-y-1">
                <Link
                    href="/admin/accounts"
                    class="inline-flex items-center gap-1 text-body-sm font-medium text-ink-muted hover:text-ink"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >arrow_forward</span
                    >
                    العودة للحسابات
                </Link>
                <h1
                    class="text-headline-md font-semibold tracking-tight text-ink"
                >
                    {{ account.display_name }}
                </h1>
                <p class="text-body-sm text-ink-muted">
                    {{
                        account.verified_at
                            ? `موثّق ${formatDate(account.verified_at, { withYear: true })}${account.verified_by_name ? ` بواسطة ${account.verified_by_name}` : ''}`
                            : 'بدون شارة توثيق'
                    }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="can('accounts.verify') && !account.verified_at"
                    type="button"
                    class="flex h-11 items-center gap-1.5 rounded-md bg-survey-orange px-4 text-body-sm font-semibold text-white hover:bg-survey-orange-hover"
                    @click="verify"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >verified</span
                    >
                    توثيق
                </button>
                <button
                    v-if="can('accounts.verify') && account.verified_at"
                    type="button"
                    class="flex h-11 items-center gap-1.5 rounded-md border-[1.5px] border-sand-tint px-4 text-body-sm font-semibold text-ink hover:bg-surface-container"
                    @click="unverify"
                >
                    إزالة الشارة
                </button>
                <button
                    v-if="can('accounts.deactivate')"
                    type="button"
                    class="flex h-11 items-center gap-1.5 rounded-md border-[1.5px] px-4 text-body-sm font-semibold"
                    :class="
                        account.is_active
                            ? 'border-error/40 text-error hover:bg-error-container'
                            : 'border-sand-tint text-ink hover:bg-surface-container'
                    "
                    @click="confirming = true"
                >
                    {{ account.is_active ? 'إيقاف الحساب' : 'تفعيل الحساب' }}
                </button>
            </div>
        </div>

        <div
            class="overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-xs"
        >
            <dl class="divide-y divide-sand-tint">
                <div
                    v-for="row in rows"
                    :key="row.label"
                    class="grid gap-1 px-5 py-3.5 sm:grid-cols-[180px_1fr] sm:items-baseline"
                >
                    <dt class="text-body-sm font-semibold text-ink-muted">
                        {{ row.label }}
                    </dt>
                    <dd
                        class="text-body-md text-ink"
                        :dir="
                            row.label === 'البريد الإلكتروني' ||
                            row.label === 'واتساب' ||
                            row.label === 'الموقع'
                                ? 'ltr'
                                : undefined
                        "
                    >
                        {{ row.value }}
                    </dd>
                </div>
            </dl>
        </div>

        <AppConfirmDialog
            :open="confirming"
            :title="account.is_active ? 'إيقاف الحساب' : 'تفعيل الحساب'"
            :message="
                account.is_active
                    ? `سيتوقف «${account.display_name}» عن تسجيل الدخول ونشر إعلانات جديدة. إعلاناته الحالية تبقى كما هي.`
                    : `سيتمكن «${account.display_name}» من تسجيل الدخول ونشر الإعلانات من جديد.`
            "
            :confirm-label="account.is_active ? 'إيقاف' : 'تفعيل'"
            :processing="processing"
            @confirm="confirmActive"
            @cancel="confirming = false"
        />
    </AdminLayout>
</template>
