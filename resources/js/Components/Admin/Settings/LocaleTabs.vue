<script setup lang="ts">
import type { SettingsLocale } from '@/types';

defineProps<{
    // A red dot appears on a language that has validation errors, even when its tab is not open.
    errors: Record<SettingsLocale, boolean>;
}>();

const model = defineModel<SettingsLocale>({ required: true });

const tabs: { key: SettingsLocale; label: string }[] = [
    { key: 'ar', label: 'العربية' },
    { key: 'en', label: 'English' },
];
</script>

<template>
    <div
        role="tablist"
        aria-label="لغة المحتوى"
        class="flex shrink-0 items-center gap-1.5"
    >
        <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="model === tab.key"
            class="relative h-9 rounded-full border-[1.5px] px-4 text-body-sm font-medium transition-colors"
            :class="
                model === tab.key
                    ? 'border-ink bg-ink text-white'
                    : 'border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container'
            "
            @click="model = tab.key"
        >
            {{ tab.label }}
            <span
                v-if="errors[tab.key]"
                class="absolute -end-0.5 -top-0.5 h-2.5 w-2.5 rounded-full border-2 border-surface-container-lowest bg-error"
                aria-label="يوجد أخطاء"
            />
        </button>
    </div>
</template>
