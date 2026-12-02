<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    name: string;
}>();

// WHY: The files live in public/svg/categories-icons and are served by URL.
// A CSS mask paints them with currentColor, so `text-*` classes still colour
// the icon (an <img> cannot inherit text colour).
const maskStyle = computed(() => {
    const url = `url('/svg/categories-icons/${props.name}.svg')`;

    return { maskImage: url, WebkitMaskImage: url };
});
</script>

<template>
    <!-- The URL is built from an enum-validated key, never from free user input. -->
    <span
        class="inline-block shrink-0 bg-current [mask-size:contain] [mask-position:center] [mask-repeat:no-repeat]"
        aria-hidden="true"
        :style="maskStyle"
    />
</template>
