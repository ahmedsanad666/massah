<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminFormDrawer from '@/Components/Admin/Admins/AdminFormDrawer.vue';
import AdminSectionTabs from '@/Components/Admin/Admins/AdminSectionTabs.vue';
import AdminTableRow from '@/Components/Admin/Admins/AdminTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { useAdminFilters } from '@/Composables/useAdminFilters';
import { usePermissions } from '@/Composables/usePermissions';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { AdminListItem, AdminRoleOption } from '@/types';

const props = defineProps<{
    admins: AdminListItem[];
    roleOptions: AdminRoleOption[];
    actorIsSuperAdmin: boolean;
}>();

const page = usePage();
const { can } = usePermissions();
const canCreate = computed(() => can('admins.create'));
const canEdit = computed(() => can('admins.edit'));
const canDelete = computed(() => can('admins.delete'));
// Mirrors the server rule: only a Super Admin can change another Super Admin.
function canTouch(admin: AdminListItem): boolean {
    const isSuperAdmin = props.roleOptions.some(
        (role) => role.is_locked && admin.roles.includes(role.name),
    );

    return props.actorIsSuperAdmin || !isSuperAdmin;
}

const currentEmail = computed(() => page.props.auth.admin?.email ?? '');

const { search, status, isFiltering, rows, totalCount, reset } =
    useAdminFilters(() => props.admins);

const drawerOpen = ref(false);
const editing = ref<AdminListItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(admin: AdminListItem): void {
    editing.value = admin;
    drawerOpen.value = true;
}

const activeTarget = ref<AdminListItem | null>(null);
const toggling = ref(false);

function requestToggle(admin: AdminListItem): void {
    if (admin.is_active) {
        activeTarget.value = admin;

        return;
    }

    patchActive(admin);
}

function confirmDeactivate(): void {
    if (!activeTarget.value) {
        return;
    }

    patchActive(activeTarget.value);
}

function patchActive(admin: AdminListItem): void {
    toggling.value = true;
    router.patch(
        `/admin/admins/${admin.public_id}/active`,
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

const deleteTarget = ref<AdminListItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/admins/${deleteTarget.value.public_id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

const dismissedError = ref<string | null>(null);
const adminError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.admin ?? null;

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
        title="المشرفون والأدوار"
        active-nav="admins"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'المشرفون والأدوار' },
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
                        المشرفون والأدوار
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    حسابات فريق الإدارة والأدوار التي تحدد ما يمكنهم فعله
                </p>
            </div>

            <button
                v-if="canCreate"
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة مشرف</span>
            </button>
        </div>

        <AdminSectionTabs current="admins" />

        <div
            v-if="adminError"
            role="alert"
            class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
        >
            <span>{{ adminError }}</span>
            <button
                type="button"
                aria-label="إغلاق التنبيه"
                @click="dismissedError = adminError"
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
                        for="admin-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <input
                        id="admin-search"
                        v-model="search"
                        type="text"
                        placeholder="الاسم أو البريد أو الدور..."
                        :class="fieldClasses"
                    />
                </div>
                <div class="flex w-full flex-col gap-1.5 sm:w-48">
                    <label
                        for="admin-status"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >الحالة</label
                    >
                    <select
                        id="admin-status"
                        v-model="status"
                        :class="[fieldClasses, 'cursor-pointer']"
                    >
                        <option value="all">الكل</option>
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
                            <th scope="col" :class="headerCell">الاسم</th>
                            <th scope="col" :class="headerCell">البريد</th>
                            <th scope="col" :class="headerCell">الأدوار</th>
                            <th scope="col" :class="headerCell">آخر دخول</th>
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
                        <AdminTableRow
                            v-for="admin in rows"
                            :key="admin.public_id"
                            :admin="admin"
                            :can-edit="canEdit && canTouch(admin)"
                            :can-delete="canDelete && canTouch(admin)"
                            :is-self="admin.email === currentEmail"
                            @edit="openEdit(admin)"
                            @toggle-active="requestToggle(admin)"
                            @remove="deleteTarget = admin"
                        />
                        <tr v-if="rows.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-body-md text-ink-muted"
                            >
                                {{
                                    isFiltering
                                        ? 'لا توجد نتائج مطابقة'
                                        : 'لا يوجد مشرفون'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="flex items-center justify-between border-t border-sand-tint bg-surface-container-low px-5 py-3 text-body-sm text-ink-muted"
            >
                <span>إجمالي المشرفين: {{ totalCount }}</span>
                <span v-if="isFiltering">المعروض: {{ rows.length }}</span>
            </div>
        </div>

        <AdminFormDrawer
            :open="drawerOpen"
            :admin="editing"
            :role-options="roleOptions"
            :actor-is-super-admin="actorIsSuperAdmin"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="activeTarget !== null"
            title="إيقاف المشرف"
            :message="`لن يستطيع «${activeTarget?.name ?? ''}» تسجيل الدخول.`"
            confirm-label="إيقاف"
            :processing="toggling"
            @confirm="confirmDeactivate"
            @cancel="activeTarget = null"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف المشرف"
            :message="`سيتم حذف «${deleteTarget?.name ?? ''}» نهائياً. لا يمكن التراجع عن هذا الإجراء.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
