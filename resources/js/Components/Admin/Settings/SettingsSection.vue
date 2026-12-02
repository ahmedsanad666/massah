<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <section
        class="rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs md:p-6"
    >
        <header class="mb-space-md flex items-start gap-2.5">
            <span
                class="mt-0.5 text-[18px] leading-none font-bold text-survey-orange"
                aria-hidden="true"
                >◆</span
            >
            <div class="min-w-0 flex-1 space-y-0.5">
                <h2 class="text-headline-sm font-semibold text-ink">
                    {{ title }}
                </h2>
                <p v-if="description" class="text-body-sm text-ink-muted">
                    {{ description }}
                </p>
            </div>
            <!-- Slot for section-level controls such as the language tabs. -->
            <slot name="actions" />
        </header>

        <div class="flex flex-col gap-space-md">
            <slot />
        </div>
    </section>
</template>
