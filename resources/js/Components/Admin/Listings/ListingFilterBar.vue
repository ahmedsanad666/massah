<script setup lang="ts">
import {
    dealTypeLabels,
    directionLabels,
    statusLabels,
    trashedLabels,
} from '@/lib/listingLabels';
import type {
    ListingFilterState,
    ListingOptions,
    ListingStatus,
} from '@/types';

defineProps<{
    options: ListingOptions;
    isFiltering: boolean;
}>();

const emit = defineEmits<{
    reset: [];
}>();

// WHY: The parent owns the state (useListingFilters). defineModel lets this component edit it without mutating a prop.
const model = defineModel<ListingFilterState>({ required: true });

const statusPills: { value: ListingStatus | ''; label: string }[] = [
    { value: '', label: 'الكل' },
    { value: 'active', label: statusLabels.active },
    { value: 'closed', label: statusLabels.closed },
    { value: 'hidden', label: statusLabels.hidden },
];

const fieldClasses =
    'h-11 w-full rounded border-[1.5px] border-sand-tint bg-surface px-3.5 text-body-sm text-ink transition-colors focus:border-survey-orange focus:outline-none';
const labelClasses =
    'text-label-code-lg font-bold tracking-wider text-ink-muted uppercase';
</script>

<template>
    <div
        class="space-y-space-md rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-5 shadow-xs"
    >
        <form class="flex flex-wrap items-end gap-3" @submit.prevent>
            <div class="flex min-w-[240px] flex-1 flex-col gap-1.5">
                <label for="listing-search" :class="labelClasses">بحث</label>
                <div class="relative">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-ink-muted [direction:rtl]!"
                        >search</span
                    >
                    <input
                        id="listing-search"
                        v-model="model.search"
                        type="text"
                        placeholder="العنوان أو الموديل أو كود الإعلان..."
                        :class="[fieldClasses, 'ps-11']"
                    />
                </div>
            </div>

            <button
                type="button"
                class="flex h-11 items-center gap-1.5 rounded-md px-4 text-body-sm font-medium text-ink-muted transition-colors hover:bg-surface-container hover:text-ink disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="!isFiltering"
                @click="emit('reset')"
            >
                <span class="material-symbols-outlined text-[18px]"
                    >refresh</span
                >
                <span>مسح الفلاتر</span>
            </button>
        </form>

        <!-- Status pills (design system 9.5) -->
        <div
            class="flex flex-wrap items-center gap-2"
            role="group"
            aria-label="تصفية حسب الحالة"
        >
            <button
                v-for="pill in statusPills"
                :key="pill.value"
                type="button"
                class="rounded-full px-3 py-1.5 text-body-sm transition-colors"
                :class="
                    model.status === pill.value
                        ? 'bg-ink font-medium text-white'
                        : 'border-[1.5px] border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container-high'
                "
                :aria-pressed="model.status === pill.value"
                @click="model.status = pill.value"
            >
                {{ pill.label }}
            </button>
        </div>

        <div
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6"
        >
            <div class="flex flex-col gap-1.5">
                <label for="listing-direction" :class="labelClasses"
                    >النوع</label
                >
                <select
                    id="listing-direction"
                    v-model="model.direction"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option value="">الكل</option>
                    <option
                        v-for="direction in options.directions"
                        :key="direction"
                        :value="direction"
                    >
                        {{ directionLabels[direction] }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="listing-deal" :class="labelClasses">الصفقة</label>
                <select
                    id="listing-deal"
                    v-model="model.deal_type"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option value="">الكل</option>
                    <option
                        v-for="deal in options.deal_types"
                        :key="deal"
                        :value="deal"
                    >
                        {{ dealTypeLabels[deal] }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="listing-category" :class="labelClasses"
                    >التصنيف</label
                >
                <select
                    id="listing-category"
                    v-model="model.category_id"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option value="">كل التصنيفات</option>
                    <option
                        v-for="category in options.categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ '— '.repeat(category.depth) }}{{ category.label }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="listing-brand" :class="labelClasses">الماركة</label>
                <select
                    id="listing-brand"
                    v-model="model.brand_id"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option value="">كل الماركات</option>
                    <option
                        v-for="brand in options.brands"
                        :key="brand.id"
                        :value="brand.id"
                    >
                        {{ brand.name }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="listing-governorate" :class="labelClasses"
                    >المحافظة</label
                >
                <select
                    id="listing-governorate"
                    v-model="model.governorate_id"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option value="">كل المحافظات</option>
                    <option
                        v-for="governorate in options.governorates"
                        :key="governorate.id"
                        :value="governorate.id"
                    >
                        {{ governorate.name_ar }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="listing-trashed" :class="labelClasses"
                    >المحذوفة</label
                >
                <select
                    id="listing-trashed"
                    v-model="model.trashed"
                    :class="[fieldClasses, 'cursor-pointer']"
                >
                    <option
                        v-for="mode in options.trashed"
                        :key="mode"
                        :value="mode"
                    >
                        {{ trashedLabels[mode] }}
                    </option>
                </select>
            </div>
        </div>
    </div>
</template>
