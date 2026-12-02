<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { PaginationLink } from '@/types';

const props = withDefaults(
    defineProps<{
        // Laravel's `meta.links`: [prev, 1, 2, ..., next]. Urls already keep the active filters.
        links: PaginationLink[];
        // Partial reload keys, so only the table data is refetched.
        only?: string[];
    }>(),
    { only: undefined },
);

const previous = computed(() => props.links[0] ?? null);
const next = computed(() => props.links[props.links.length - 1] ?? null);
// WHY: Everything between the first and last entry is a page number or an ellipsis.
const pages = computed(() => props.links.slice(1, -1));

const baseButton =
    'flex h-9 min-w-9 items-center justify-center rounded px-2 text-body-sm font-medium transition-colors';
const idle =
    'border-[1.5px] border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container-high';
const disabled =
    'cursor-not-allowed border-[1.5px] border-sand-tint bg-surface-container text-ink-muted/50';
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="التنقل بين الصفحات"
        class="flex flex-wrap items-center justify-center gap-1.5"
    >
        <!-- In RTL the previous page sits on the right, so it points right. -->
        <Link
            v-if="previous?.url"
            :href="previous.url"
            :only="only"
            preserve-scroll
            :class="[baseButton, idle]"
            aria-label="الصفحة السابقة"
        >
            <span class="material-symbols-outlined text-[20px]"
                >chevron_right</span
            >
        </Link>
        <span v-else :class="[baseButton, disabled]" aria-hidden="true">
            <span class="material-symbols-outlined text-[20px]"
                >chevron_right</span
            >
        </span>

        <template v-for="(link, index) in pages" :key="index">
            <Link
                v-if="link.url && !link.active"
                :href="link.url"
                :only="only"
                preserve-scroll
                :class="[baseButton, idle]"
                :aria-label="`الصفحة ${link.label}`"
            >
                <span class="font-mono">{{ link.label }}</span>
            </Link>
            <span
                v-else-if="link.active"
                :class="[baseButton, 'bg-ink text-white']"
                aria-current="page"
            >
                <span class="font-mono">{{ link.label }}</span>
            </span>
            <span
                v-else
                class="flex h-9 min-w-6 items-center justify-center text-ink-muted"
                aria-hidden="true"
                >…</span
            >
        </template>

        <Link
            v-if="next?.url"
            :href="next.url"
            :only="only"
            preserve-scroll
            :class="[baseButton, idle]"
            aria-label="الصفحة التالية"
        >
            <span class="material-symbols-outlined text-[20px]"
                >chevron_left</span
            >
        </Link>
        <span v-else :class="[baseButton, disabled]" aria-hidden="true">
            <span class="material-symbols-outlined text-[20px]"
                >chevron_left</span
            >
        </span>
    </nav>
</template>
