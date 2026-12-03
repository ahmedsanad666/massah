<script setup lang="ts">
import { formatNumber } from '@/lib/format';
import type { GovernorateItem } from '@/types';

defineProps<{
    governorate: GovernorateItem;
    canEdit: boolean;
}>();

const emit = defineEmits<{
    edit: [];
    toggleActive: [];
}>();

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr class="transition-colors duration-150 hover:bg-surface-container-low">
        <td class="px-5 py-3.5 text-body-md font-semibold text-ink">
            {{ governorate.name_ar }}
        </td>

        <td class="px-5 py-3.5 text-body-sm text-ink" dir="ltr">
            {{ governorate.name_en }}
        </td>

        <td class="px-5 py-3.5">
            <span
                class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                dir="ltr"
            >
                /{{ governorate.slug }}
            </span>
        </td>

        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ formatNumber(governorate.listings_count) }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    governorate.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        governorate.is_active
                            ? 'bg-verified-green'
                            : 'bg-outline'
                    "
                />
                {{ governorate.is_active ? 'مفعّلة' : 'معطّلة' }}
            </span>
        </td>

        <td class="px-5 py-3.5">
            <div v-if="canEdit" class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل المحافظة"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="governorate.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        governorate.is_active
                            ? 'تعطيل المحافظة'
                            : 'تفعيل المحافظة'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{
                            governorate.is_active
                                ? 'visibility'
                                : 'visibility_off'
                        }}
                    </span>
                </button>
            </div>
        </td>
    </tr>
</template>
