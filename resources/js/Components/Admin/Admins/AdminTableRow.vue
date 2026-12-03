<script setup lang="ts">
import { formatDate } from '@/lib/format';
import type { AdminListItem } from '@/types';

defineProps<{
    admin: AdminListItem;
    canEdit: boolean;
    canDelete: boolean;
    isSelf: boolean;
}>();

const emit = defineEmits<{
    edit: [];
    toggleActive: [];
    remove: [];
}>();

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr class="transition-colors duration-150 hover:bg-surface-container-low">
        <td class="px-5 py-3.5">
            <span class="text-body-md font-semibold text-ink">
                {{ admin.name }}
            </span>
        </td>
        <td class="px-5 py-3.5">
            <span class="text-body-sm text-ink" dir="ltr">{{
                admin.email
            }}</span>
        </td>
        <td class="px-5 py-3.5">
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="role in admin.roles"
                    :key="role"
                    class="rounded-full border border-sand-tint bg-surface-container px-2.5 py-0.5 text-label-code-md text-ink"
                >
                    {{ role }}
                </span>
                <span
                    v-if="admin.roles.length === 0"
                    class="text-body-sm text-ink-muted"
                    >—</span
                >
            </div>
        </td>
        <td class="px-5 py-3.5 text-body-sm text-ink-muted">
            {{
                formatDate(admin.last_login_at, {
                    withTime: true,
                    withYear: true,
                })
            }}
        </td>
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    admin.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        admin.is_active ? 'bg-verified-green' : 'bg-outline'
                    "
                />
                {{ admin.is_active ? 'مفعّل' : 'موقوف' }}
            </span>
        </td>
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    v-if="canEdit"
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل المشرف"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    v-if="canEdit && !isSelf"
                    type="button"
                    :class="actionButton"
                    :title="admin.is_active ? 'إيقاف' : 'تفعيل'"
                    :aria-label="
                        admin.is_active ? 'إيقاف المشرف' : 'تفعيل المشرف'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ admin.is_active ? 'visibility_off' : 'visibility' }}
                    </span>
                </button>
                <button
                    v-if="canDelete && !isSelf"
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف المشرف"
                    @click="emit('remove')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >delete</span
                    >
                </button>
            </div>
        </td>
    </tr>
</template>
