<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    photos: string[];
    title: string;
    href: string;
}>();

const track = ref<HTMLElement | null>(null);
const current = ref(0);

// WHY: The scroll position is the only source of truth, so swipes and arrows cannot disagree.
// In RTL scrollLeft counts down from 0, so its sign is dropped.
function onScroll(): void {
    if (track.value) {
        current.value = Math.round(
            Math.abs(track.value.scrollLeft) / track.value.clientWidth,
        );
    }
}

function show(index: number): void {
    const slide = track.value?.children[index] as HTMLElement | undefined;

    // offsetLeft is already negative in RTL, so this works in both directions.
    track.value?.scrollTo({ left: slide?.offsetLeft ?? 0 });
}

const arrow =
    'absolute top-1/2 hidden size-9 -translate-y-1/2 items-center justify-center rounded bg-surface-container-lowest/95 text-ink opacity-0 shadow-sm transition group-hover/slider:opacity-100 hover:bg-survey-orange hover:text-on-primary focus-visible:opacity-100 disabled:pointer-events-none disabled:opacity-0! pointer-fine:flex';
</script>

<template>
    <div class="group/slider absolute inset-0">
        <div
            ref="track"
            tabindex="-1"
            class="relative flex h-full snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto overflow-y-hidden motion-safe:scroll-smooth [&::-webkit-scrollbar]:hidden"
            @scroll.passive="onScroll"
        >
            <!-- The card title already links here, so keyboard users skip these copies. -->
            <Link
                v-for="(photo, index) in photos"
                :key="photo"
                :href="href"
                tabindex="-1"
                class="h-full w-full shrink-0 snap-start snap-always"
            >
                <img
                    :src="photo"
                    :alt="index === 0 ? title : `${title} - صورة ${index + 1}`"
                    loading="lazy"
                    class="h-full w-full object-cover"
                />
            </Link>
        </div>

        <template v-if="photos.length > 1">
            <!-- In RTL, start is the right side, so "previous" points right. -->
            <button
                type="button"
                aria-label="الصورة السابقة"
                class="start-3"
                :class="arrow"
                :disabled="current === 0"
                @click="show(current - 1)"
            >
                <span class="material-symbols-outlined" aria-hidden="true"
                    >chevron_right</span
                >
            </button>
            <button
                type="button"
                aria-label="الصورة التالية"
                class="end-3"
                :class="arrow"
                :disabled="current === photos.length - 1"
                @click="show(current + 1)"
            >
                <span class="material-symbols-outlined" aria-hidden="true"
                    >chevron_left</span
                >
            </button>

            <div
                class="pointer-events-none absolute end-3 bottom-3 flex items-center gap-1 rounded bg-ink/75 px-2 py-2 backdrop-blur-sm"
                aria-hidden="true"
            >
                <span
                    v-for="(photo, index) in photos"
                    :key="photo"
                    class="h-1.5 rounded-full transition-all duration-300"
                    :class="
                        index === current
                            ? 'w-5 bg-survey-orange'
                            : 'w-1.5 bg-white/60'
                    "
                />
            </div>
        </template>
    </div>
</template>
