<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CategoryIcon from '@/Components/Shared/CategoryIcon.vue';
import SectionHeader from '@/Components/Shared/SectionHeader.vue';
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
        <SectionHeader
            class="mb-8 border-b-2 border-dashed border-sand-tint pb-3"
        >
            التصنيفات المساحية الرئيسية
        </SectionHeader>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
            <Link
                v-for="item in categories"
                :key="item.slug"
                :href="`/equipment?category=${item.slug}`"
                class="group flex flex-col items-center rounded-md border-2 border-sand-tint bg-surface-container-lowest p-4 text-center transition-all hover:border-survey-orange/50 hover:bg-sand/40 hover:shadow-card-hover"
            >
                <div
                    class="mb-3 flex h-14 w-14 items-center justify-center rounded-md bg-sand-tint/70 text-ink transition-colors group-hover:bg-survey-orange group-hover:text-on-primary"
                >
                    <CategoryIcon :name="item.icon" class="h-8 w-8" />
                </div>
                <h3
                    class="mb-1 text-body-sm font-bold text-ink transition-colors group-hover:text-survey-orange"
                >
                    {{ item.name_ar }}
                </h3>
                <p
                    class="font-mono text-label-code-md text-ink-muted"
                    dir="ltr"
                >
                    {{ item.name_en }}
                </p>
            </Link>
        </div>
    </section>
</template>
