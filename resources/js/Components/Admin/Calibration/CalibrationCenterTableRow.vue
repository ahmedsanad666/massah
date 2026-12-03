<script setup lang="ts">
import type { CalibrationCenterItem } from '@/types';

defineProps<{
    center: CalibrationCenterItem;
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
        <!-- Logo + name -->
        <td class="px-5 py-3.5">
            <div class="flex items-center gap-3">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-low"
                >
                    <img
                        v-if="center.logo_url"
                        :src="center.logo_url"
                        :alt="center.name_ar"
                        class="h-full w-full object-cover"
                    />
                    <span
                        v-else
                        class="material-symbols-outlined text-[22px] text-outline-variant"
                        >verified</span
                    >
                </div>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <span
                        class="max-w-full truncate text-body-md font-semibold text-ink"
                    >
                        {{ center.name_ar }}
                    </span>
                    <span
                        class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                        dir="ltr"
                    >
                        {{ center.name_en }}
                    </span>
                </div>
            </div>
        </td>

        <!-- Governorate -->
        <td class="px-5 py-3.5 text-body-sm font-medium text-ink">
            {{ center.governorate_name }}
        </td>

        <!-- Phone -->
        <td class="px-5 py-3.5">
            <span
                v-if="center.phone"
                class="font-mono text-label-code-lg text-ink"
                dir="ltr"
            >
                {{ center.phone }}
            </span>
            <span v-else class="text-ink-muted">—</span>
        </td>

        <!-- ISO -->
        <td class="px-5 py-3.5">
            <span
                v-if="center.is_iso_17025"
                class="inline-flex items-center gap-1.5 rounded-full border border-verified-green/30 bg-tertiary-fixed/40 px-3 py-1 text-label-code-lg font-medium text-on-tertiary-container"
                :title="center.iso_accreditation_number ?? undefined"
            >
                <span class="material-symbols-outlined text-[14px]"
                    >verified</span
                >
                ISO 17025
            </span>
            <span v-else class="text-ink-muted">—</span>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    center.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="
                        center.is_active ? 'bg-verified-green' : 'bg-outline'
                    "
                />
                {{ center.is_active ? 'مفعّل' : 'معطّل' }}
            </span>
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل المركز"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="center.is_active ? 'تعطيل' : 'تفعيل'"
                    :aria-label="
                        center.is_active ? 'تعطيل المركز' : 'تفعيل المركز'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ center.is_active ? 'visibility' : 'visibility_off' }}
                    </span>
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف المركز"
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
