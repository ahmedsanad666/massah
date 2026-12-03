<script setup lang="ts">
import { formatNumber } from '@/lib/format';
import type { RoleListItem } from '@/types';

defineProps<{
    role: RoleListItem;
    canManage: boolean;
}>();

const emit = defineEmits<{
    edit: [];
    remove: [];
}>();

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr class="transition-colors duration-150 hover:bg-surface-container-low">
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-2 text-body-md font-semibold text-ink"
            >
                {{ role.name }}
                <span
                    v-if="role.is_locked"
                    class="material-symbols-outlined text-[16px] text-ink-muted"
                    title="دور مقفل"
                >
                    lock
                </span>
            </span>
        </td>
        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ formatNumber(role.admins_count) }}
            </span>
        </td>
        <td class="px-5 py-3.5 text-center">
            <span class="font-mono text-label-code-lg text-ink">
                {{
                    role.is_locked
                        ? 'الكل'
                        : formatNumber(role.permissions.length)
                }}
            </span>
        </td>
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    v-if="canManage"
                    type="button"
                    :class="actionButton"
                    :title="role.is_locked ? 'عرض' : 'تعديل'"
                    :aria-label="role.is_locked ? 'عرض الدور' : 'تعديل الدور'"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ role.is_locked ? 'visibility' : 'edit' }}
                    </span>
                </button>
                <button
                    v-if="canManage && !role.is_locked"
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف الدور"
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
