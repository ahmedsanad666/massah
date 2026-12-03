<script setup lang="ts">
import { formatNumber } from '@/lib/format';
import type { OrganizationTypeItem } from '@/types';

defineProps<{
    organizationType: OrganizationTypeItem;
    canEdit: boolean;
    canDelete: boolean;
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
                {{ organizationType.name_ar }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <span class="text-body-sm text-ink" dir="ltr">
                {{ organizationType.name_en }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <span
                class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                dir="ltr"
            >
                /{{ organizationType.slug }}
            </span>
        </td>

        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ formatNumber(organizationType.profiles_count) }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    organizationType.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        organizationType.is_active
                            ? 'bg-verified-green'
                            : 'bg-outline'
                    "
                />
                {{ organizationType.is_active ? 'مفعّل' : 'معطّل' }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    v-if="canEdit"
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل النوع"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    v-if="canEdit"
                    type="button"
                    :class="actionButton"
                    :title="organizationType.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        organizationType.is_active
                            ? 'تعطيل النوع'
                            : 'تفعيل النوع'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{
                            organizationType.is_active
                                ? 'visibility_off'
                                : 'visibility'
                        }}
                    </span>
                </button>
                <button
                    v-if="canDelete"
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف النوع"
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
