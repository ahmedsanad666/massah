<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, shallowRef } from 'vue';
import CategoryDropdown from '@/Components/Public/Home/CategoryDropdown.vue';
import AppSearchSelect from '@/Components/Shared/AppSearchSelect.vue';
import { listingTypeOptions } from '@/lib/listingLabels';
import type { ListingTypeOption } from '@/lib/listingLabels';
import type { HomeCategory, HomeGovernorate } from '@/types';

const props = defineProps<{
    governorates: HomeGovernorate[];
    categories: HomeCategory[];
}>();

const governorateOptions = computed(() => [
    { value: '', label: 'كل المحافظات' },
    ...props.governorates.map((item) => ({
        value: item.slug,
        label: item.name_ar,
    })),
]);

// null means every type.
const type = shallowRef<ListingTypeOption | null>(null);
const query = ref('');
const category = ref('');
const governorate = ref('');

const types: { label: string; value: ListingTypeOption | null }[] = [
    { label: 'الكل', value: null },
    ...listingTypeOptions.map((option) => ({
        label: option.label,
        value: option,
    })),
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

    if (type.value !== null) {
        data.direction = type.value.direction;
        data.deal_type = type.value.deal_type;
    }

    router.get('/equipment', data);
}
</script>

<template>
    <section
        class="relative border-b border-sand-tint px-margin-mobile py-24 md:px-6 lg:px-margin"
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
                    class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-sand-tint pb-3"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="material-symbols-outlined text-[20px] text-survey-orange"
                            aria-hidden="true"
                            >tune</span
                        >
                        <span class="text-body-sm font-bold text-ink"
                            >الفلاتر</span
                        >
                    </div>
                    <div
                        role="group"
                        aria-label="نوع الإعلان"
                        class="flex flex-wrap items-center gap-1 rounded-md border border-sand-tint bg-sand-tint/60 p-1 text-body-sm font-semibold"
                    >
                        <button
                            v-for="item in types"
                            :key="item.label"
                            type="button"
                            class="rounded px-4 py-1.5 transition-colors"
                            :class="
                                type === item.value
                                    ? 'bg-ink text-on-primary'
                                    : 'text-ink hover:bg-surface-container-lowest/70'
                            "
                            :aria-pressed="type === item.value"
                            @click="type = item.value"
                        >
                            {{ item.label }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 pt-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label
                            for="home-query"
                            class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                        >
                            اسم الجهاز/ الماركة / الموديل
                        </label>
                        <div class="relative">
                            <!-- WHY: The icon font forces direction: ltr, so the wrapper is what gets positioned. -->
                            <span
                                class="pointer-events-none absolute inset-y-0 start-3 flex items-center"
                            >
                                <span
                                    class="material-symbols-outlined text-[20px] text-survey-orange"
                                    aria-hidden="true"
                                    >search</span
                                >
                            </span>
                            <input
                                id="home-query"
                                v-model="query"
                                type="text"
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
                        <CategoryDropdown
                            id="home-category"
                            v-model="category"
                            :categories="categories"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label
                            for="home-governorate"
                            class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                        >
                            المحافظة
                        </label>
                        <AppSearchSelect
                            id="home-governorate"
                            v-model="governorate"
                            :options="governorateOptions"
                            search-placeholder="ابحث عن محافظة..."
                        />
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
