<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminSectionTabs from '@/Components/Admin/Admins/AdminSectionTabs.vue';
import RoleFormDrawer from '@/Components/Admin/Admins/RoleFormDrawer.vue';
import RoleTableRow from '@/Components/Admin/Admins/RoleTableRow.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import { usePermissions } from '@/Composables/usePermissions';
import { useRoleFilters } from '@/Composables/useRoleFilters';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { PermissionGroup, RoleListItem } from '@/types';

const props = defineProps<{
    roles: RoleListItem[];
    permissionGroups: PermissionGroup[];
}>();

const page = usePage();
const { can } = usePermissions();
const canManage = computed(() => can('roles.manage'));

const { search, isFiltering, rows, totalCount, reset } = useRoleFilters(
    () => props.roles,
);

const drawerOpen = ref(false);
const editing = ref<RoleListItem | null>(null);

function openAdd(): void {
    editing.value = null;
    drawerOpen.value = true;
}

function openEdit(role: RoleListItem): void {
    editing.value = role;
    drawerOpen.value = true;
}

const deleteTarget = ref<RoleListItem | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(
        `/admin/roles/${encodeURIComponent(deleteTarget.value.name)}`,
        {
            preserveScroll: true,
            onFinish: () => {
                deleting.value = false;
                deleteTarget.value = null;
            },
        },
    );
}

const dismissedError = ref<string | null>(null);
const roleError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.role ?? null;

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
                    كل دور مجموعة صلاحيات يمكن منحها لمشرف
                </p>
            </div>

            <button
                v-if="canManage"
                type="button"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-5 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98]"
                @click="openAdd"
            >
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>إضافة دور</span>
            </button>
        </div>

        <AdminSectionTabs current="roles" />

        <div
            v-if="roleError"
            role="alert"
            class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
        >
            <span>{{ roleError }}</span>
            <button
                type="button"
                aria-label="إغلاق التنبيه"
                @click="dismissedError = roleError"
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
                        for="role-search"
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                        >بحث</label
                    >
                    <input
                        id="role-search"
                        v-model="search"
                        type="text"
                        placeholder="اسم الدور..."
                        :class="fieldClasses"
                    />
                </div>
                <button
                    type="button"
                    class="flex h-11 items-center gap-1.5 rounded-md px-4 text-body-sm font-medium text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                    @click="reset"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >refresh</span
                    >
                    <span>مسح البحث</span>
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
                            <th scope="col" :class="headerCell">الدور</th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                المشرفون
                            </th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الصلاحيات
                            </th>
                            <th
                                scope="col"
                                :class="[headerCell, 'text-center']"
                            >
                                الإجراءات
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-tint">
                        <RoleTableRow
                            v-for="role in rows"
                            :key="role.name"
                            :role="role"
                            :can-manage="canManage"
                            @edit="openEdit(role)"
                            @remove="deleteTarget = role"
                        />
                        <tr v-if="rows.length === 0">
                            <td
                                colspan="4"
                                class="px-5 py-12 text-center text-body-md text-ink-muted"
                            >
                                {{
                                    isFiltering
                                        ? 'لا توجد نتائج مطابقة'
                                        : 'لا توجد أدوار'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                class="border-t border-sand-tint bg-surface-container-low px-5 py-3 text-body-sm text-ink-muted"
            >
                إجمالي الأدوار: {{ totalCount }}
            </div>
        </div>

        <RoleFormDrawer
            :open="drawerOpen"
            :role="editing"
            :permission-groups="permissionGroups"
            @close="drawerOpen = false"
        />

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف الدور"
            :message="`سيتم حذف الدور «${deleteTarget?.name ?? ''}» نهائياً.`"
            confirm-label="حذف"
            :processing="deleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
