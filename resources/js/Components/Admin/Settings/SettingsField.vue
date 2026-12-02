<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    for: string;
    error?: string;
    hint?: string;
    // `recommended` turns the counter orange once the text is longer than search engines usually show.
    counter?: { current: number; max: number; recommended?: number };
}>();

const counterClass = computed(() => {
    if (!props.counter) {
        return '';
    }

    if (props.counter.current > props.counter.max) {
        return 'text-error';
    }

    if (
        props.counter.recommended !== undefined &&
        props.counter.current > props.counter.recommended
    ) {
        return 'text-survey-orange';
    }

    return 'text-ink-muted';
});
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between gap-2">
            <label :for="props.for" class="text-body-sm font-semibold text-ink">
                {{ label }}
            </label>
            <span
                v-if="counter"
                class="font-mono text-label-code-md"
                :class="counterClass"
                dir="ltr"
            >
                {{ counter.current }}/{{ counter.max }}
            </span>
        </div>

        <slot />

        <p v-if="hint && !error" class="text-body-sm text-ink-muted">
            {{ hint }}
        </p>
        <p v-if="error" role="alert" class="text-body-sm text-error">
            {{ error }}
        </p>
    </div>
</template>
