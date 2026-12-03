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
        icon: 'map',
        value: '100%',
        label: 'تغطية محافظات مصرية',
    },
    {
        icon: 'apartment',
        value: formatNumber(props.stats.organizations_count),
        label: 'مكتب وتوكيل هندسي معتمد',
    },
    {
        icon: 'handshake',
        value: '0%',
        label: 'عمولات أو رسوم خفية',
    },
]);
</script>

<template>
    <section
        class="mx-auto w-full max-w-canvas px-margin-mobile py-8 md:px-6 lg:px-margin"
    >
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div
                v-for="item in items"
                :key="item.label"
                class="flex items-center gap-3 rounded-md border border-sand-tint bg-surface-container/60 p-3"
            >
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded bg-survey-orange/10 text-survey-orange"
                >
                    <span class="material-symbols-outlined text-[20px]">{{
                        item.icon
                    }}</span>
                </div>
                <div>
                    <div
                        class="font-mono text-body-lg font-bold text-ink"
                        dir="ltr"
                    >
                        {{ item.value }}
                    </div>
                    <div class="text-label-code-md text-ink-muted">
                        {{ item.label }}
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
