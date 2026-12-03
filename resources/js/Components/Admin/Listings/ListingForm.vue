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
import AppSwitch from '@/Components/Shared/AppSwitch.vue';
import { usePermissions } from '@/Composables/usePermissions';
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
    model_id: props.listing?.model_id ?? '',
    model_other: props.listing?.model_other ?? '',
    serial_number: props.listing?.serial_number ?? '',
    title: props.listing?.title ?? '',
    description: props.listing?.description ?? '',
    seo_description: props.listing?.seo_description ?? '',
    condition: props.listing?.condition ?? '',
    manufacture_year: props.listing?.manufacture_year ?? '',
    has_calibration_certificate:
        props.listing?.has_calibration_certificate ?? false,
    has_warranty: props.listing?.has_warranty ?? false,
    governorate_id: props.listing?.governorate_id ?? '',
    whatsapp_number: props.listing?.whatsapp_number ?? '',
    accessories: (props.listing?.accessories ?? []).map((accessory) => ({
        id: accessory.id,
        quantity: accessory.quantity,
    })),
    photos: [],
});

// WHY: A model only makes sense under its brand, so the list is filtered by the chosen brand in the browser.
const brandModels = computed<{ id: number; name: string }[]>(() => {
    if (form.brand_id === '') {
        return [];
    }

    const models: { id: number; name: string }[] = props.options.models.filter(
        (model) => model.brand_id === form.brand_id,
    );
    const own = props.listing;

    // The listing's own model stays selectable even if an admin has disabled it since.
    if (
        own?.model_id &&
        own.brand_id === form.brand_id &&
        !models.some((model) => model.id === own.model_id)
    ) {
        models.push({ id: own.model_id, name: own.model_name ?? '' });
    }

    return models;
});

// The select is shown only when the brand has catalog models; otherwise the admin types the model.
const showModelSelect = computed(() => brandModels.value.length > 0);

// "Other" = the model is not in the catalog, so the admin types it. Starts on for a listing saved that way.
const useOtherModel = ref(
    props.listing !== undefined &&
        props.listing.model_id === null &&
        !!props.listing.model_other,
);

const showOtherInput = computed(
    () => !showModelSelect.value || useOtherModel.value,
);

// WHY: A typed model is saved into the brand's catalog, so the admin should know it is being kept.
const modelHint = computed(() =>
    form.brand_id !== '' && showOtherInput.value
        ? 'سيُضاف هذا الموديل تلقائياً إلى قائمة موديلات الماركة عند الحفظ.'
        : undefined,
);

// One select value for both "a catalog model" and the "other" choice.
const modelChoice = computed<number | 'other' | ''>({
    get: () => (useOtherModel.value ? 'other' : form.model_id),
    set: (value) => {
        if (value === 'other') {
            useOtherModel.value = true;
            form.model_id = '';

            return;
        }

        useOtherModel.value = false;
        form.model_id = value === '' ? '' : Number(value);
    },
});

// A model belongs to one brand, so changing the brand drops the old model choice.
watch(
    () => form.brand_id,
    () => {
        form.model_id = '';
        useOtherModel.value = false;
    },
);

// Accessories: every active accessory is a checkbox, and a selected one gets a quantity stepper.
// A listing's own accessories are kept in the list even if the admin has disabled them since.
const accessoryChoices = computed(() => {
    const choices = [...props.options.accessories];

    for (const own of props.listing?.accessories ?? []) {
        if (!choices.some((choice) => choice.id === own.id)) {
            choices.push({
                id: own.id,
                name_ar: own.name_ar,
                name_en: own.name_en,
            });
        }
    }

    return choices;
});

function accessoryQuantity(id: number): number | null {
    return form.accessories.find((row) => row.id === id)?.quantity ?? null;
}

function toggleAccessory(id: number): void {
    form.accessories =
        accessoryQuantity(id) === null
            ? [...form.accessories, { id, quantity: 1 }]
            : form.accessories.filter((row) => row.id !== id);
}

function stepAccessory(id: number, step: number): void {
    form.accessories = form.accessories.map((row) =>
        row.id === id
            ? {
                  ...row,
                  quantity: Math.min(99, Math.max(1, row.quantity + step)),
              }
            : row,
    );
}

// Accessory errors come back per row, e.g. `accessories.0.quantity`.
const accessoryError = computed<string | undefined>(
    () =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('accessories'),
        )?.[1],
);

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

// Newest first, so the common recent years are at the top of the list.
const yearOptions = Array.from(
    { length: maxYear - 1950 + 1 },
    (_, index) => maxYear - index,
);

// WHY: A server error describes the old value. Once the admin edits that field the message is stale, so drop it.
for (const key of Object.keys(form.data()) as (keyof ListingFormData)[]) {
    watch(
        () => form[key],
        () => {
            if (key === 'photos') {
                form.clearErrors(...(Object.keys(photoErrors.value) as []));

                return;
            }

            if (key === 'accessories') {
                form.clearErrors(
                    ...(Object.keys(form.errors).filter((errorKey) =>
                        errorKey.startsWith('accessories'),
                    ) as []),
                );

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
    // WHY: Typed model text is sent only while its input is visible. Otherwise text left over from
    // another brand would be saved into the new brand's catalog.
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

            if (!showOtherInput.value) {
                payload.model_other = '';
            }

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

        if (data.accessories.length === 0) {
            delete payload.accessories;
        }

        if (!showOtherInput.value) {
            payload.model_other = '';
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
                    label="الرقم التسلسلي (اختياري)"
                    for="listing-serial"
                    :error="form.errors.serial_number"
                    hint="لا يظهر للزوار. يستخدمه المشرفون للتحقق من المعدات المسروقة."
                >
                    <input
                        id="listing-serial"
                        v-model="form.serial_number"
                        type="text"
                        dir="ltr"
                        autocomplete="off"
                        :class="[
                            inputClass(form.errors.serial_number),
                            'text-start',
                        ]"
                    />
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

                <!-- Brand and model sit in one row, so the model field follows the brand -->
                <SettingsField
                    label="الموديل (اختياري)"
                    :for="
                        showModelSelect
                            ? 'listing-model'
                            : 'listing-model-other'
                    "
                    :error="form.errors.model_id ?? form.errors.model_other"
                    :hint="modelHint"
                >
                    <div class="flex flex-col gap-2">
                        <!-- Catalog dropdown: only when the chosen brand has models -->
                        <select
                            v-if="showModelSelect"
                            id="listing-model"
                            v-model="modelChoice"
                            :class="[
                                inputClass(form.errors.model_id),
                                'cursor-pointer',
                            ]"
                        >
                            <option value="">بدون موديل</option>
                            <option
                                v-for="model in brandModels"
                                :key="model.id"
                                :value="model.id"
                            >
                                {{ model.name }}
                            </option>
                            <option value="other">
                                لم أجد الموديل؟ أضف موديلاً جديداً
                            </option>
                        </select>

                        <!-- Typed name: the brand has no models, or the admin chose "add a new model" -->
                        <input
                            v-if="showOtherInput"
                            id="listing-model-other"
                            v-model="form.model_other"
                            type="text"
                            dir="ltr"
                            placeholder="TS16"
                            :class="[
                                inputClass(form.errors.model_other),
                                'text-start',
                            ]"
                        />
                    </div>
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
                    <select
                        id="listing-year"
                        v-model="form.manufacture_year"
                        :class="[
                            inputClass(form.errors.manufacture_year),
                            'cursor-pointer',
                        ]"
                    >
                        <option value="">غير محددة</option>
                        <option
                            v-for="year in yearOptions"
                            :key="year"
                            :value="year"
                        >
                            {{ year }}
                        </option>
                    </select>
                </SettingsField>
            </div>
        </SettingsSection>

        <!-- Certificate, warranty and accessories -->
        <SettingsSection
            title="الوثائق والملحقات"
            description="بيانات حسب ما يذكره المُعلن. المنصة وسيط ولا تتحقق منها."
        >
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <div
                    class="flex items-center justify-between gap-3 rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
                >
                    <div class="flex flex-col">
                        <span class="text-body-sm font-semibold text-ink"
                            >شهادة معايرة</span
                        >
                        <span class="text-body-sm text-ink-muted"
                            >حسب المُعلن</span
                        >
                    </div>
                    <AppSwitch
                        v-model="form.has_calibration_certificate"
                        label="يوجد شهادة معايرة"
                    />
                </div>

                <div
                    class="flex items-center justify-between gap-3 rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
                >
                    <div class="flex flex-col">
                        <span class="text-body-sm font-semibold text-ink"
                            >ضمان</span
                        >
                        <span class="text-body-sm text-ink-muted"
                            >حسب المُعلن</span
                        >
                    </div>
                    <AppSwitch
                        v-model="form.has_warranty"
                        label="المعدة تحت الضمان"
                    />
                </div>
            </div>

            <SettingsField
                v-if="accessoryChoices.length > 0"
                label="الملحقات المرفقة (اختياري)"
                for="listing-accessories"
                :error="accessoryError"
            >
                <div
                    id="listing-accessories"
                    class="grid grid-cols-1 gap-2 sm:grid-cols-2"
                >
                    <div
                        v-for="accessory in accessoryChoices"
                        :key="accessory.id"
                        class="flex items-center justify-between gap-2 rounded-md border-[1.5px] px-3 py-2 transition-colors"
                        :class="
                            accessoryQuantity(accessory.id) !== null
                                ? 'border-survey-orange bg-survey-orange-soft'
                                : 'border-sand-tint bg-surface-container-lowest'
                        "
                    >
                        <label
                            class="flex min-w-0 flex-1 cursor-pointer items-center gap-2"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 shrink-0 accent-survey-orange"
                                :checked="
                                    accessoryQuantity(accessory.id) !== null
                                "
                                @change="toggleAccessory(accessory.id)"
                            />
                            <span
                                class="truncate text-body-sm font-medium text-ink"
                                >{{ accessory.name_ar }}</span
                            >
                        </label>

                        <div
                            v-if="accessoryQuantity(accessory.id) !== null"
                            class="flex items-center gap-1"
                            dir="ltr"
                        >
                            <button
                                type="button"
                                class="flex h-7 w-7 items-center justify-center rounded border-[1.5px] border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container-high"
                                :aria-label="`تقليل كمية ${accessory.name_ar}`"
                                @click="stepAccessory(accessory.id, -1)"
                            >
                                <span
                                    class="material-symbols-outlined text-[16px]"
                                    >remove</span
                                >
                            </button>
                            <span
                                class="min-w-6 text-center font-mono text-label-code-lg text-ink"
                                >{{ accessoryQuantity(accessory.id) }}</span
                            >
                            <button
                                type="button"
                                class="flex h-7 w-7 items-center justify-center rounded border-[1.5px] border-sand-tint bg-surface-container-lowest text-ink hover:bg-surface-container-high"
                                :aria-label="`زيادة كمية ${accessory.name_ar}`"
                                @click="stepAccessory(accessory.id, 1)"
                            >
                                <span
                                    class="material-symbols-outlined text-[16px]"
                                    >add</span
                                >
                            </button>
                        </div>
                    </div>
                </div>
            </SettingsField>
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
