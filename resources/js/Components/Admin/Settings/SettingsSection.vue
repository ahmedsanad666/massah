<script setup lang="ts">
import SectionHeader from '@/Components/Shared/SectionHeader.vue';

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
            <div class="min-w-0 flex-1 space-y-0.5">
                <SectionHeader size="sm">{{ title }}</SectionHeader>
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
