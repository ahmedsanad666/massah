<script setup lang="ts">
import { computed } from 'vue';
import { statusLabels } from '@/lib/listingLabels';
import type { ListingStatus } from '@/types';

const props = defineProps<{
    status: ListingStatus;
    // A soft-deleted listing shows "محذوف" whatever its last status was.
    deleted?: boolean;
}>();

const tone = computed(() => {
    if (props.deleted) {
        return {
            chip: 'border-error/30 bg-error-container text-on-error-container',
            dot: 'bg-error',
            label: 'محذوف',
        };
    }

    switch (props.status) {
        case 'active':
            return {
                chip: 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container',
                dot: 'bg-verified-green',
                label: statusLabels.active,
            };
        case 'hidden':
            return {
                chip: 'border-error/30 bg-error-container text-on-error-container',
                dot: 'bg-error',
                label: statusLabels.hidden,
            };
        default:
            return {
                chip: 'border-sand-tint bg-surface-container text-ink-muted',
                dot: 'bg-outline',
                label: statusLabels.closed,
            };
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium whitespace-nowrap"
        :class="tone.chip"
    >
        <span class="h-1.5 w-1.5 rounded-full" :class="tone.dot" />
        {{ tone.label }}
    </span>
</template>
