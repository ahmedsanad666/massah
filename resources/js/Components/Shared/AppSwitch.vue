<script setup lang="ts">
// WHY: One toggle for every boolean field, so the on/off look and the RTL thumb direction stay the same.
defineProps<{
    // Screen-reader name of the switch.
    label: string;
}>();

const model = defineModel<boolean>({ required: true });
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="model"
        :aria-label="label"
        class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
        :class="model ? 'bg-survey-orange' : 'bg-outline-variant'"
        @click="model = !model"
    >
        <span
            class="absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-surface-container-lowest shadow-xs transition-transform"
            :class="model ? 'ltr:translate-x-5 rtl:-translate-x-5' : ''"
        />
    </button>
</template>
