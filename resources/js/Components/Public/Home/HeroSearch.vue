<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { HomeCategory, HomeGovernorate } from '@/types';

defineProps<{
    governorates: HomeGovernorate[];
    categories: HomeCategory[];
}>();

type Direction = 'all' | 'offer' | 'request';
type Deal = 'all' | 'sale' | 'rent';

const direction = ref<Direction>('all');
const deal = ref<Deal>('all');
const query = ref('');
const category = ref('');
const governorate = ref('');

const directions: { id: Direction; label: string }[] = [
    { id: 'all', label: 'الكل (عرض وطلب)' },
    { id: 'offer', label: 'عروض متاحة (معدات جاهزة)' },
    { id: 'request', label: 'طلبات شراء واستئجار' },
];

const deals: { id: Deal; label: string }[] = [
    { id: 'all', label: 'الكل' },
    { id: 'sale', label: 'بيع وشراء' },
    { id: 'rent', label: 'إيجار ميداني' },
];

const tags = [
    '#Leica_TS16',
    '#Trimble_R12i',
    '#Topcon_GM55',
    '#Sokkia_CX105',
    '#DJI_M300_RTK',
    '#ميزان_ليكا_NA730',
];

function submitSearch(): void {
    const data: Record<string, string> = {};
    const term = query.value.trim();

    if (term !== '') {
        data.q = term;
    }

    if (category.value !== '') {
        data.category = category.value;
    }

    if (governorate.value !== '') {
        data.governorate = governorate.value;
    }

    if (direction.value !== 'all') {
        data.direction = direction.value;
    }

    if (deal.value !== 'all') {
        data.deal_type = deal.value;
    }

    router.get('/equipment', data);
}
</script>

<template>
    <section
        class="relative overflow-hidden border-b border-sand-tint px-margin-mobile py-24 md:px-6 lg:px-margin"
    >
        <div class="dot-pattern pointer-events-none absolute inset-0" />
        <div class="relative mx-auto max-w-canvas">
            <div class="mx-auto mb-8 max-w-3xl text-center">
                <div
                    class="mb-4 inline-flex items-center gap-2 rounded-full border border-sand-tint bg-sand-tint/70 px-3 py-1.5 font-mono text-body-sm text-ink-muted"
                >
                    <span class="h-2 w-2 rounded-full bg-survey-orange" />
                    <span>
                        المنصة المساحية للمعدات والحلول الجيوديسية في مصر
                    </span>
                </div>
                <h1
                    class="text-headline-lg-mobile font-bold text-ink md:text-headline-lg lg:text-headline-xl"
                >
                    سوق الأجهزة والمعدات المساحية في مصر
                </h1>
                <p class="mt-3 text-body-lg text-ink-muted">
                    منصة المهندسين والمساحين لتداول وتأجير وفحص محطات الرصد،
                    مستقبلات
                    <span class="font-mono" dir="ltr">GNSS/RTK</span>، وموازين
                    القامة، مع تواصل مباشر دون وسيط.
                </p>
            </div>

            <form
                class="relative rounded-md border-2 border-sand-tint bg-surface-container-lowest p-4 shadow-card-hover sm:p-6"
                @submit.prevent="submitSearch"
            >
                <div
                    class="absolute end-6 -top-3.5 inline-flex items-center gap-1.5 rounded bg-survey-orange px-3 py-0.5 font-mono text-label-code-sm font-bold text-on-primary"
                    dir="ltr"
                >
                    <span class="material-symbols-outlined text-[13px]"
                        >location_searching</span
                    >
                    SEARCH_FILTER
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-tint pb-3"
                >
                    <div
                        class="flex flex-wrap items-center gap-1 rounded-md border border-sand-tint bg-sand-tint/60 p-1 text-body-sm font-semibold"
                    >
                        <button
                            v-for="item in directions"
                            :key="item.id"
                            type="button"
                            class="rounded px-4 py-1.5 transition-colors"
                            :class="
                                direction === item.id
                                    ? 'bg-ink text-on-primary'
                                    : 'text-ink hover:bg-surface-container-lowest/70'
                            "
                            @click="direction = item.id"
                        >
                            {{ item.label }}
                        </button>
                    </div>
                    <div
                        class="flex flex-wrap items-center gap-2 text-body-sm text-ink-muted"
                    >
                        <span class="font-mono text-ink">نوع المعاملة:</span>
                        <label
                            v-for="item in deals"
                            :key="item.id"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded border border-sand-tint px-2.5 py-1"
                            :class="
                                deal === item.id
                                    ? 'bg-surface-container-lowest text-ink'
                                    : 'bg-sand/50 text-ink'
                            "
                        >
                            <input
                                v-model="deal"
                                class="accent-survey-orange"
                                type="radio"
                                name="deal"
                                :value="item.id"
                            />
                            <span>{{ item.label }}</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 pt-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label
                            for="home-query"
                            class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                        >
                            اسم الجهاز أو الموديل
                        </label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined pointer-events-none absolute start-3 top-2.5 text-[20px] text-survey-orange"
                            >
                                search
                            </span>
                            <input
                                id="home-query"
                                v-model="query"
                                type="text"
                                dir="auto"
                                placeholder="مثلاً: Total Station Leica TS16"
                                class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 ps-10 pe-3 text-body-sm text-ink placeholder:text-ink-muted/60 focus:border-survey-orange focus:bg-surface-container-lowest focus:outline-none"
                            />
                        </div>
                    </div>
                    <div class="md:col-span-3">
                        <label
                            for="home-category"
                            class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                        >
                            تصنيف المعدة
                        </label>
                        <select
                            id="home-category"
                            v-model="category"
                            class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 px-3 text-body-sm text-ink focus:border-survey-orange focus:outline-none"
                        >
                            <option value="">جميع التصنيفات الهندسية</option>
                            <option
                                v-for="item in categories"
                                :key="item.slug"
                                :value="item.slug"
                            >
                                {{ item.name_ar }}
                            </option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label
                            for="home-governorate"
                            class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                        >
                            المحافظة
                        </label>
                        <select
                            id="home-governorate"
                            v-model="governorate"
                            class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 px-3 text-body-sm text-ink focus:border-survey-orange focus:outline-none"
                        >
                            <option value="">كل المحافظات</option>
                            <option
                                v-for="item in governorates"
                                :key="item.slug"
                                :value="item.slug"
                            >
                                {{ item.name_ar }}
                            </option>
                        </select>
                    </div>
                    <div class="flex items-end md:col-span-2">
                        <button
                            type="submit"
                            class="flex h-11 w-full items-center justify-center gap-2 rounded-md bg-survey-orange text-body-sm font-bold text-on-primary transition-colors hover:bg-survey-orange-hover"
                        >
                            <span class="material-symbols-outlined text-[19px]"
                                >explore</span
                            >
                            ابحث في المعدات
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3">
                    <span class="font-mono text-label-code-md text-ink-muted">
                        بحث متكرر:
                    </span>
                    <button
                        v-for="tag in tags"
                        :key="tag"
                        type="button"
                        class="rounded border border-sand-tint bg-sand/60 px-2.5 py-1 font-mono text-label-code-md text-ink"
                        dir="ltr"
                        @click="
                            query = tag.replace('#', '').replaceAll('_', ' ')
                        "
                    >
                        {{ tag }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</template>
