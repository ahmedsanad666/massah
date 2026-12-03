<script setup lang="ts">
import { formatNumber } from '@/lib/format';
import type { AccessoryItem } from '@/types';

defineProps<{
    accessory: AccessoryItem;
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
        <!-- Arabic name -->
        <td class="px-5 py-3.5">
            <span class="truncate text-body-md font-semibold text-ink">
                {{ accessory.name_ar }}
            </span>
        </td>

        <!-- English name + slug -->
        <td class="px-5 py-3.5">
            <div class="flex flex-col gap-0.5" dir="ltr">
                <span class="w-fit text-body-sm font-medium text-ink">
                    {{ accessory.name_en }}
                </span>
                <span
                    class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                >
                    /{{ accessory.slug }}
                </span>
            </div>
        </td>

        <!-- Sort order -->
        <td class="px-5 py-3.5 text-center">
            <span class="font-mono text-label-code-lg text-ink-muted" dir="ltr">
                {{ formatNumber(accessory.sort_order) }}
            </span>
        </td>

        <!-- Listings count -->
        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ formatNumber(accessory.listings_count) }}
            </span>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    accessory.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        accessory.is_active ? 'bg-verified-green' : 'bg-outline'
                    "
                />
                {{ accessory.is_active ? 'مفعّل' : 'معطّل' }}
            </span>
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل الملحق"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="accessory.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        accessory.is_active ? 'تعطيل الملحق' : 'تفعيل الملحق'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{
                            accessory.is_active
                                ? 'visibility'
                                : 'visibility_off'
                        }}
                    </span>
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف الملحق"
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
