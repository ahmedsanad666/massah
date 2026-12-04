<script setup lang="ts">
// The one heading style for every section, on public and admin pages.
withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg';
        // Use h1 for the title of the page itself.
        as?: 'h1' | 'h2';
        // A centered title has no bar: the bar only marks titles at the side.
        centered?: boolean;
    }>(),
    { size: 'md', as: 'h2' },
);

const sizes = {
    sm: { bar: 'h-6', title: 'text-headline-sm' },
    md: { bar: 'h-8', title: 'text-headline-md' },
    lg: { bar: 'h-8 md:h-9', title: 'text-headline-md md:text-headline-lg' },
};
</script>

<template>
    <div
        class="flex items-center gap-3"
        :class="{ 'justify-center text-center': centered }"
    >
        <span
            v-if="!centered"
            class="w-1.25 shrink-0 rounded-full bg-survey-orange"
            :class="sizes[size].bar"
            aria-hidden="true"
        />
        <component
            :is="as"
            class="font-bold text-on-surface"
            :class="sizes[size].title"
        >
            <slot />
        </component>
    </div>
</template>
