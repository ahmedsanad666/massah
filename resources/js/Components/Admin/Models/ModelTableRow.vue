<script setup lang="ts">
import { formatNumber } from '@/lib/format';
import type { EquipmentModelItem } from '@/types';

defineProps<{
    model: EquipmentModelItem;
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
        <!-- Model name + slug -->
        <td class="px-5 py-3.5">
            <div class="flex flex-col gap-0.5">
                <span
                    class="w-fit max-w-full truncate text-body-md font-semibold text-ink"
                    dir="ltr"
                >
                    {{ model.name }}
                </span>
                <span
                    class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                    dir="ltr"
                >
                    /{{ model.slug }}
                </span>
            </div>
        </td>

        <!-- Brand -->
        <td class="px-5 py-3.5 text-body-sm font-medium text-ink">
            {{ model.brand_name }}
        </td>

        <!-- Category -->
        <td class="px-5 py-3.5 text-body-sm text-ink-muted">
            {{ model.category_name }}
        </td>

        <!-- Listings count -->
        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ formatNumber(model.listings_count) }}
            </span>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    model.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        model.is_active ? 'bg-verified-green' : 'bg-outline'
                    "
                />
                {{ model.is_active ? 'مفعّل' : 'معطّل' }}
            </span>
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل الموديل"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="model.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        model.is_active ? 'تعطيل الموديل' : 'تفعيل الموديل'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ model.is_active ? 'visibility' : 'visibility_off' }}
                    </span>
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف الموديل"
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
