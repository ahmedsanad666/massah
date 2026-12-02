<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import ListingAccountPicker from '@/Components/Admin/Listings/ListingAccountPicker.vue';
import ListingPhotoPicker from '@/Components/Admin/Listings/ListingPhotoPicker.vue';
import ListingStatusChip from '@/Components/Admin/Listings/ListingStatusChip.vue';
import {
    inputClass,
    textareaClass,
} from '@/Components/Admin/Settings/fieldClasses';
import PhoneField from '@/Components/Admin/Settings/PhoneField.vue';
import SettingsField from '@/Components/Admin/Settings/SettingsField.vue';
import SettingsSection from '@/Components/Admin/Settings/SettingsSection.vue';
import { usePermissions } from '@/Composables/usePermissions';
import { toLatinDigits } from '@/lib/format';
import {
    conditionLabels,
    dealTypeLabels,
    directionLabels,
    listingTypeLabel,
    statusLabels,
} from '@/lib/listingLabels';
import type {
    ListingFormData,
    ListingItem,
    ListingOptions,
    ListingStatus,
} from '@/types';

// MODULE: Listings (frontend) | WHY: One form serves Create and Edit, so the two screens
// cannot drift apart (the server does the same with the ListingContentRules trait).
const props = defineProps<{
    mode: 'create' | 'edit';
    options: ListingOptions;
    // Present in edit mode only.
    listing?: ListingItem;
}>();

const emit = defineEmits<{
    status: [];
}>();

const { can } = usePermissions();
const isCreate = computed(() => props.mode === 'create');
const maxYear = new Date().getFullYear() + 1;

const form = useForm<ListingFormData>({
    account_public_id: '',
    status: 'active',
    direction: props.listing?.direction ?? '',
    deal_type: props.listing?.deal_type ?? '',
    category_id: props.listing?.category_id ?? '',
    brand_id: props.listing?.brand_id ?? '',
    model_name: props.listing?.model_name ?? '',
    title: props.listing?.title ?? '',
    description: props.listing?.description ?? '',
    seo_description: props.listing?.seo_description ?? '',
    condition: props.listing?.condition ?? '',
    manufacture_year: props.listing?.manufacture_year ?? '',
    governorate_id: props.listing?.governorate_id ?? '',
    whatsapp_number: props.listing?.whatsapp_number ?? '',
    photos: [],
});

// New listings can go live or wait hidden. Closing only makes sense for a listing that already ran.
const createStatuses = computed<
    { value: ListingStatus; label: string; hint: string }[]
>(() => [
    {
        value: 'active',
        label: statusLabels.active,
        hint: 'يظهر للزوار فور الحفظ.',
    },
    {
        value: 'hidden',
        label: statusLabels.hidden,
        hint: 'لن يظهر للزوار حتى تفعّله من الإدارة.',
    },
]);

const typeLabel = computed(() =>
    form.direction !== '' && form.deal_type !== ''
        ? listingTypeLabel(form.direction, form.deal_type)
        : null,
);

// Photo errors come back as `photos` or `photos.2` (one key per rejected file).
const photoErrors = computed<Record<string, string>>(() =>
    Object.fromEntries(
        Object.entries(form.errors).filter(([key]) => key.startsWith('photos')),
    ),
);

function onYearInput(event: Event): void {
    const digits = toLatinDigits(
        (event.target as HTMLInputElement).value,
    ).slice(0, 4);
    form.manufacture_year = digits === '' ? '' : Number(digits);
}

// WHY: A server error describes the old value. Once the admin edits that field the message is stale, so drop it.
for (const key of Object.keys(form.data()) as (keyof ListingFormData)[]) {
    watch(
        () => form[key],
        () => {
            if (key === 'photos') {
                form.clearErrors(...(Object.keys(photoErrors.value) as []));

                return;
            }

            form.clearErrors(key);
        },
    );
}

const root = ref<HTMLElement | null>(null);

// WHY: On a long form the first error can be off screen, so bring it into view.
async function revealFirstError(): Promise<void> {
    await nextTick();
    root.value
        ?.querySelector('[role="alert"]')
        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function submit(): void {
    // WHY: 'errors' keeps the scroll position only when validation fails and the page stays.
    // A successful save redirects to the list, which should open at the top.
    const options = {
        preserveScroll: 'errors' as const,
        onError: () => void revealFirstError(),
    };

    if (props.listing) {
        // WHY: The owner and status are not editable here (UpdateListingRequest drops them anyway).
        form.transform((data) => {
            const payload: Record<string, unknown> = { ...data };
            delete payload.account_public_id;
            delete payload.status;
            delete payload.photos;

            return payload as ListingFormData;
        }).put(`/admin/listings/${props.listing.public_id}`, options);

        return;
    }

    form.transform((data) => {
        const payload: Record<string, unknown> = { ...data };

        // WHY: An empty list would be sent as an empty string; leave the key out instead.
        if (data.photos.length === 0) {
            delete payload.photos;
        }

        return payload as ListingFormData;
    }).post('/admin/listings', { ...options, forceFormData: true });
}

const segmentBase =
    'flex h-11 flex-1 items-center justify-center gap-1.5 rounded-md border-[1.5px] px-4 text-body-sm font-semibold transition-colors';
const segmentOn = 'border-ink bg-ink text-white';
const segmentOff =
    'border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container-high';
</script>

<template>
    <form
        ref="root"
        class="flex flex-col gap-space-md"
        novalidate
        @submit.prevent="submit"
    >
        <!-- Owner and status -->
        <SettingsSection
            title="صاحب الإعلان والحالة"
            :description="
                isCreate
                    ? 'اختر الحساب الذي سيُنشر الإعلان باسمه.'
                    : 'صاحب الإعلان لا يمكن تغييره بعد النشر.'
            "
        >
            <template v-if="isCreate">
                <SettingsField
                    label="الحساب"
                    for="listing-account"
                    :error="form.errors.account_public_id"
                >
                    <ListingAccountPicker
                        id="listing-account"
                        v-model="form.account_public_id"
                        :error="form.errors.account_public_id"
                    />
                </SettingsField>

                <SettingsField
                    label="حالة الإعلان"
                    for="listing-status"
                    :error="form.errors.status"
                    :hint="
                        createStatuses.find((s) => s.value === form.status)
                            ?.hint
                    "
                >
                    <div
                        id="listing-status"
                        class="flex gap-2"
                        role="radiogroup"
                        aria-label="حالة الإعلان"
                    >
                        <button
                            v-for="choice in createStatuses"
                            :key="choice.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.status === choice.value"
                            :class="[
                                segmentBase,
                                form.status === choice.value
                                    ? segmentOn
                                    : segmentOff,
                            ]"
                            @click="form.status = choice.value"
                        >
                            {{ choice.label }}
                        </button>
                    </div>
                </SettingsField>
            </template>

            <div
                v-else-if="listing"
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <p class="truncate text-body-md font-semibold text-ink">
                        {{ listing.account.display_name }}
                    </p>
                    <p
                        class="w-fit max-w-full truncate text-body-sm text-ink-muted"
                        dir="ltr"
                    >
                        {{ listing.account.email }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <ListingStatusChip
                        :status="listing.status"
                        :deleted="listing.deleted_at !== null"
                    />
                    <button
                        v-if="can('listings.moderate')"
                        type="button"
                        class="flex h-9 items-center gap-1.5 rounded-md border-[1.5px] border-sand-tint px-3.5 text-body-sm font-semibold text-ink transition-colors hover:bg-surface-container"
                        @click="emit('status')"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >swap_horiz</span
                        >
                        تغيير الحالة
                    </button>
                </div>
            </div>
        </SettingsSection>

        <!-- Type -->
        <SettingsSection
            title="نوع الإعلان"
            description="هل تعرض معدة أم تطلبها؟ وهل الصفقة بيع أم إيجار؟"
        >
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <SettingsField
                    label="الاتجاه"
                    for="listing-direction"
                    :error="form.errors.direction"
                >
                    <div
                        id="listing-direction"
                        class="flex gap-2"
                        role="radiogroup"
                        aria-label="الاتجاه"
                    >
                        <button
                            v-for="direction in options.directions"
                            :key="direction"
                            type="button"
                            role="radio"
                            :aria-checked="form.direction === direction"
                            :class="[
                                segmentBase,
                                form.direction === direction
                                    ? segmentOn
                                    : segmentOff,
                            ]"
                            @click="form.direction = direction"
                        >
                            {{ directionLabels[direction] }}
                        </button>
                    </div>
                </SettingsField>

                <SettingsField
                    label="الصفقة"
                    for="listing-deal"
                    :error="form.errors.deal_type"
                >
                    <div
                        id="listing-deal"
                        class="flex gap-2"
                        role="radiogroup"
                        aria-label="الصفقة"
                    >
                        <button
                            v-for="deal in options.deal_types"
                            :key="deal"
                            type="button"
                            role="radio"
                            :aria-checked="form.deal_type === deal"
                            :class="[
                                segmentBase,
                                form.deal_type === deal
                                    ? segmentOn
                                    : segmentOff,
                            ]"
                            @click="form.deal_type = deal"
                        >
                            {{ dealTypeLabels[deal] }}
                        </button>
                    </div>
                </SettingsField>
            </div>

            <p
                v-if="typeLabel"
                class="flex items-center gap-2 text-body-sm text-ink-muted"
            >
                سيظهر الإعلان كـ
                <span
                    class="rounded-full bg-survey-orange px-3 py-1 text-label-code-lg font-medium text-white"
                    >{{ typeLabel }}</span
                >
            </p>
        </SettingsSection>

        <!-- Equipment -->
        <SettingsSection
            title="بيانات المعدة"
            description="التصنيف والماركة والحالة الفنية."
        >
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <SettingsField
                    label="التصنيف"
                    for="listing-category"
                    :error="form.errors.category_id"
                >
                    <select
                        id="listing-category"
                        v-model="form.category_id"
                        :class="[
                            inputClass(form.errors.category_id),
                            'cursor-pointer',
                        ]"
                    >
                        <option value="" disabled>اختر التصنيف</option>
                        <option
                            v-for="category in options.categories"
                            :key="category.id"
                            :value="category.id"
                        >
                            {{ '— '.repeat(category.depth)
                            }}{{ category.label }}
                        </option>
                    </select>
                </SettingsField>

                <SettingsField
                    label="الماركة (اختياري)"
                    for="listing-brand"
                    :error="form.errors.brand_id"
                >
                    <select
                        id="listing-brand"
                        v-model="form.brand_id"
                        :class="[
                            inputClass(form.errors.brand_id),
                            'cursor-pointer',
                        ]"
                    >
                        <option value="">بدون ماركة</option>
                        <option
                            v-for="brand in options.brands"
                            :key="brand.id"
                            :value="brand.id"
                        >
                            {{ brand.name }}
                        </option>
                    </select>
                </SettingsField>

                <SettingsField
                    label="الموديل (اختياري)"
                    for="listing-model"
                    :error="form.errors.model_name"
                >
                    <input
                        id="listing-model"
                        v-model="form.model_name"
                        type="text"
                        dir="ltr"
                        placeholder="TS16"
                        :class="[
                            inputClass(form.errors.model_name),
                            'text-start',
                        ]"
                    />
                </SettingsField>

                <SettingsField
                    label="الحالة (اختياري)"
                    for="listing-condition"
                    :error="form.errors.condition"
                >
                    <select
                        id="listing-condition"
                        v-model="form.condition"
                        :class="[
                            inputClass(form.errors.condition),
                            'cursor-pointer',
                        ]"
                    >
                        <option value="">غير محددة</option>
                        <option
                            v-for="condition in options.conditions"
                            :key="condition"
                            :value="condition"
                        >
                            {{ conditionLabels[condition] }}
                        </option>
                    </select>
                </SettingsField>

                <SettingsField
                    label="سنة الصنع (اختياري)"
                    for="listing-year"
                    :error="form.errors.manufacture_year"
                    :hint="`بين 1950 و ${maxYear}`"
                >
                    <input
                        id="listing-year"
                        :value="form.manufacture_year"
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        autocomplete="off"
                        dir="ltr"
                        :placeholder="String(maxYear - 1)"
                        :class="inputClass(form.errors.manufacture_year)"
                        @input="onYearInput"
                    />
                </SettingsField>
            </div>
        </SettingsSection>

        <!-- Details -->
        <SettingsSection
            title="تفاصيل الإعلان"
            description="العنوان والوصف اللذان يراهما الزوار."
        >
            <SettingsField
                label="عنوان الإعلان"
                for="listing-title"
                :error="form.errors.title"
            >
                <input
                    id="listing-title"
                    v-model="form.title"
                    type="text"
                    placeholder="مثال: توتال ستيشن Leica TS16 بحالة ممتازة"
                    :class="inputClass(form.errors.title)"
                />
            </SettingsField>

            <SettingsField
                label="الوصف (اختياري)"
                for="listing-description"
                :error="form.errors.description"
                :counter="{ current: form.description.length, max: 5000 }"
            >
                <textarea
                    id="listing-description"
                    v-model="form.description"
                    rows="6"
                    placeholder="اذكر المواصفات وحالة الجهاز وما يتضمنه العرض..."
                    :class="textareaClass(form.errors.description)"
                />
            </SettingsField>

            <SettingsField
                label="وصف محركات البحث (اختياري)"
                for="listing-seo"
                :error="form.errors.seo_description"
                hint="يظهر أسفل العنوان في نتائج جوجل. الأفضل ألا يتجاوز 160 حرفاً."
                :counter="{
                    current: form.seo_description.length,
                    max: 300,
                    recommended: 160,
                }"
            >
                <textarea
                    id="listing-seo"
                    v-model="form.seo_description"
                    rows="3"
                    :class="textareaClass(form.errors.seo_description)"
                />
            </SettingsField>
        </SettingsSection>

        <!-- Location and contact -->
        <SettingsSection
            title="الموقع والتواصل"
            description="يتواصل المشترون عبر واتساب على هذا الرقم."
        >
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <SettingsField
                    label="المحافظة"
                    for="listing-governorate"
                    :error="form.errors.governorate_id"
                >
                    <select
                        id="listing-governorate"
                        v-model="form.governorate_id"
                        :class="[
                            inputClass(form.errors.governorate_id),
                            'cursor-pointer',
                        ]"
                    >
                        <option value="" disabled>اختر المحافظة</option>
                        <option
                            v-for="governorate in options.governorates"
                            :key="governorate.id"
                            :value="governorate.id"
                        >
                            {{ governorate.name_ar }}
                        </option>
                    </select>
                </SettingsField>

                <SettingsField
                    label="رقم واتساب"
                    for="listing-whatsapp"
                    :error="form.errors.whatsapp_number"
                >
                    <PhoneField
                        id="listing-whatsapp"
                        v-model="form.whatsapp_number"
                        placeholder="1001234567"
                        :error="form.errors.whatsapp_number"
                    />
                </SettingsField>
            </div>
        </SettingsSection>

        <!-- Photos: the staging picker on create, the live manager (slot) on edit -->
        <slot name="photos">
            <SettingsSection
                title="الصور"
                description="أضف حتى 10 صور. الأولى تظهر كصورة غلاف."
            >
                <ListingPhotoPicker
                    v-model="form.photos"
                    :errors="photoErrors"
                />
            </SettingsSection>
        </slot>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-2">
            <Link
                href="/admin/listings"
                class="flex h-11 items-center rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
            >
                إلغاء
            </Link>
            <button
                type="submit"
                class="h-11 min-w-36 rounded-md bg-survey-orange px-6 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98] disabled:opacity-60"
                :disabled="form.processing"
            >
                {{
                    form.processing
                        ? 'جارٍ الحفظ...'
                        : isCreate
                          ? 'إنشاء الإعلان'
                          : 'حفظ التغييرات'
                }}
            </button>
        </div>
    </form>
</template>
