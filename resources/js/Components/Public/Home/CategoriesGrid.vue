<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { formatNumber } from '@/lib/format';
import type { HomeCategory } from '@/types';

defineProps<{
    categories: HomeCategory[];
}>();
</script>

<template>
    <section
        v-if="categories.length > 0"
        class="mx-auto w-full max-w-canvas px-margin-mobile py-12 md:px-6 lg:px-margin"
    >
        <div
            class="mb-8 flex items-center gap-3 border-b-2 border-dashed border-sand-tint pb-3"
        >
            <span class="inline-block h-3 w-3 rotate-45 bg-survey-orange" />
            <h2 class="text-headline-md font-bold text-ink">
                التصنيفات المساحية الرئيسية
            </h2>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
            <Link
                v-for="item in categories"
                :key="item.slug"
                :href="`/equipment?category=${item.slug}`"
                class="flex flex-col items-center rounded-md border-2 border-sand-tint bg-surface-container-lowest p-4 text-center transition-colors hover:border-survey-orange"
            >
                <div
                    class="mb-3 flex h-14 w-14 items-center justify-center rounded-md bg-sand-tint/70"
                >
                    <img
                        :src="`/svg/categories-icons/${item.icon}.svg`"
                        :alt="item.name_ar"
                        class="h-8 w-8"
                    />
                </div>
                <h3 class="mb-1 text-body-sm font-bold text-ink">
                    {{ item.name_ar }}
                </h3>
                <p
                    class="font-mono text-label-code-md text-ink-muted"
                    dir="ltr"
                >
                    {{ item.name_en }}
                </p>
                <span
                    class="mt-3 rounded bg-sand/60 px-2 py-0.5 font-mono text-label-code-sm text-ink-muted"
                >
                    {{ formatNumber(item.listings_count) }}
                </span>
            </Link>
        </div>
    </section>
</template>
