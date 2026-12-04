<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber } from '@/lib/format';
import type { HomeStats } from '@/types';

const props = defineProps<{
    stats: HomeStats;
}>();

const items = computed(() => [
    {
        icon: 'architecture',
        value: `${formatNumber(props.stats.listings_count)}+`,
        label: 'جهاز مساحي مسجل',
    },
    {
        icon: 'location_on',
        value: '100%',
        label: 'تغطية محافظات مصرية',
    },
    {
        icon: 'groups',
        value: formatNumber(props.stats.organizations_count),
        label: 'مكتب وتوكيل هندسي معتمد',
    },
    {
        icon: 'verified_user',
        value: '0%',
        label: 'عمولات أو رسوم خفية',
    },
]);
</script>

<template>
    <section
        class="mx-auto w-full max-w-canvas px-margin-mobile py-8 md:px-6 lg:px-margin"
    >
        <div class="overflow-hidden rounded-lg bg-ink">
            <!-- WHY: The 1px gaps show the grid's background as divider lines, so 2x2 and 4x1 need no border rules. -->
            <div
                class="grid grid-cols-2 gap-px bg-outline-variant/25 lg:grid-cols-4"
            >
                <div
                    v-for="item in items"
                    :key="item.label"
                    class="flex flex-col items-center justify-center bg-ink px-3 py-6 text-center lg:px-4 lg:py-8"
                >
                    <div
                        class="flex flex-col items-center gap-2 lg:flex-row lg:gap-3"
                    >
                        <span
                            class="material-symbols-outlined text-[36px]! text-survey-orange"
                            aria-hidden="true"
                            >{{ item.icon }}</span
                        >
                        <span
                            dir="ltr"
                            class="text-headline-lg text-white lg:text-headline-xl"
                            >{{ item.value }}</span
                        >
                    </div>
                    <div
                        class="mt-1 text-body-sm text-outline-variant lg:mt-2 lg:text-body-md"
                    >
                        {{ item.label }}
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
