<script setup lang="ts">
import { computed } from 'vue';
import type { BrandItem } from '@/types';

const props = defineProps<{
    brand: BrandItem;
}>();

const emit = defineEmits<{
    edit: [];
    toggleActive: [];
    remove: [];
}>();

// First character of the name, shown in the avatar tile (works for latin and Arabic).
const initial = computed(() =>
    (Array.from(props.brand.name.trim())[0] ?? '?').toUpperCase(),
);

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr class="transition-colors duration-150 hover:bg-surface-container-low">
        <!-- Brand: avatar + name -->
        <td class="px-5 py-3.5">
            <div class="flex items-center gap-3">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md border-[1.5px] text-body-md font-bold"
                    :class="
                        brand.is_active
                            ? 'border-survey-orange/25 bg-survey-orange-soft text-survey-orange'
                            : 'border-sand-tint bg-surface-container text-outline'
                    "
                    aria-hidden="true"
                >
                    {{ initial }}
                </span>
                <span class="truncate text-body-md font-semibold text-ink">
                    {{ brand.name }}
                </span>
            </div>
        </td>

        <!-- Slug -->
        <td class="px-5 py-3.5">
            <span
                class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                dir="ltr"
            >
                /{{ brand.slug }}
            </span>
        </td>

        <!-- Listings count -->
        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ brand.listings_count }}
            </span>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    brand.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        brand.is_active ? 'bg-verified-green' : 'bg-outline'
                    "
                />
                {{ brand.is_active ? 'مفعّلة' : 'معطّلة' }}
            </span>
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل الماركة"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="brand.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        brand.is_active ? 'تعطيل الماركة' : 'تفعيل الماركة'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ brand.is_active ? 'visibility' : 'visibility_off' }}
                    </span>
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف الماركة"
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
