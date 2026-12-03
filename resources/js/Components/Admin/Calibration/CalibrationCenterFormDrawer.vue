<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import AppSwitch from '@/Components/Shared/AppSwitch.vue';
import { toLatinDigits } from '@/lib/format';
import type {
    CalibrationCenterFormData,
    CalibrationCenterItem,
    CalibrationCenterOptions,
} from '@/types';

const props = defineProps<{
    open: boolean;
    options: CalibrationCenterOptions;
    // The center being edited, or null when adding.
    center: CalibrationCenterItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const LOGO_MAX_BYTES = 2 * 1024 * 1024;
const LOGO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const form = useForm<CalibrationCenterFormData>({
    name_ar: '',
    name_en: '',
    governorate_id: '',
    address: '',
    phone: '',
    whatsapp_number: '',
    website_url: '',
    is_iso_17025: false,
    iso_accreditation_number: '',
    is_active: true,
    sort_order: 0,
    logo: null,
    remove_logo: false,
});

const isEditing = computed(() => props.center !== null);
const title = computed(() =>
    props.center ? 'تعديل مركز المعايرة' : 'إضافة مركز معايرة',
);

// Logo preview: a local object URL for a newly picked file, otherwise the saved logo.
const fileInput = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);
const logoError = ref<string | null>(null);

function revokePreview(): void {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

const shownLogo = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    return form.remove_logo ? null : (props.center?.logo_url ?? null);
});

function onLogoPicked(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    logoError.value = null;

    if (!file) {
        return;
    }

    // WHY: Check in the browser first for fast feedback. The server validates again, since this can be bypassed.
    if (!LOGO_TYPES.includes(file.type)) {
        logoError.value = 'الشعار يجب أن يكون بصيغة JPG أو PNG أو WebP.';
        (event.target as HTMLInputElement).value = '';

        return;
    }

    if (file.size > LOGO_MAX_BYTES) {
        logoError.value = 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.';
        (event.target as HTMLInputElement).value = '';

        return;
    }

    revokePreview();
    previewUrl.value = URL.createObjectURL(file);
    form.logo = file;
    form.remove_logo = false;
}

function clearLogo(): void {
    revokePreview();
    form.logo = null;
    logoError.value = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    // Only an existing saved logo needs a removal flag.
    form.remove_logo = props.center?.logo_url != null;
}

onBeforeUnmount(revokePreview);

// WHY: One drawer serves add and edit, so the form is reset from props
// every time it opens instead of keeping stale values from the last use.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        revokePreview();
        logoError.value = null;

        if (fileInput.value) {
            fileInput.value.value = '';
        }

        form.defaults({
            name_ar: props.center?.name_ar ?? '',
            name_en: props.center?.name_en ?? '',
            governorate_id: props.center?.governorate_id ?? '',
            address: props.center?.address ?? '',
            phone: props.center?.phone ?? '',
            whatsapp_number: props.center?.whatsapp_number ?? '',
            website_url: props.center?.website_url ?? '',
            is_iso_17025: props.center?.is_iso_17025 ?? false,
            iso_accreditation_number:
                props.center?.iso_accreditation_number ?? '',
            is_active: props.center?.is_active ?? true,
            sort_order: props.center?.sort_order ?? 0,
            logo: null,
            remove_logo: false,
        });
        form.reset();
        form.clearErrors();
    },
);

// Keep digits only, and turn Arabic-Indic digits into Latin ones.
function onSortInput(event: Event): void {
    const digits = toLatinDigits((event.target as HTMLInputElement).value);
    form.sort_order = digits === '' ? 0 : Number(digits);
}

function submit(): void {
    const options = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => emit('close'),
    };

    // WHY: A file is not sent as JSON, so the form goes out as multipart. PHP does not read multipart on a
    // real PUT request, so update posts with `_method=put` and Laravel routes it as PUT.
    form.transform((data) => {
        const payload: Record<string, unknown> = { ...data };

        if (data.logo === null) {
            delete payload.logo;
        }

        if (!data.is_iso_17025) {
            payload.iso_accreditation_number = '';
        }

        return props.center ? { ...payload, _method: 'put' } : payload;
    });

    if (props.center) {
        form.post(
            `/admin/calibration-centers/${props.center.public_id}`,
            options,
        );

        return;
    }

    form.post('/admin/calibration-centers', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="center-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- Logo -->
            <div class="flex flex-col gap-1.5">
                <span :class="labelClasses">الشعار</span>
                <div class="flex items-center gap-space-md">
                    <div
                        class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-low"
                    >
                        <img
                            v-if="shownLogo"
                            :src="shownLogo"
                            alt="معاينة الشعار"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="material-symbols-outlined text-[32px] text-outline-variant"
                            >verified</span
                        >
                    </div>
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-2">
                            <label
                                for="center-logo"
                                class="flex h-9 cursor-pointer items-center gap-1.5 rounded border-[1.5px] border-sand-tint px-3.5 text-body-sm font-semibold text-ink transition-colors hover:border-survey-orange"
                            >
                                <span
                                    class="material-symbols-outlined text-[18px]"
                                    >upload</span
                                >
                                {{ shownLogo ? 'تغيير الشعار' : 'رفع شعار' }}
                            </label>
                            <button
                                v-if="shownLogo"
                                type="button"
                                class="h-9 rounded px-3 text-body-sm font-medium text-error transition-colors hover:bg-error-container"
                                @click="clearLogo"
                            >
                                إزالة
                            </button>
                        </div>
                        <input
                            id="center-logo"
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="onLogoPicked"
                        />
                        <p class="text-body-sm text-ink-muted">
                            JPG أو PNG أو WebP، حتى 2 ميجابايت.
                        </p>
                    </div>
                </div>
                <p
                    v-if="logoError || form.errors.logo"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ logoError ?? form.errors.logo }}
                </p>
            </div>

            <!-- Name AR -->
            <div class="flex flex-col gap-1.5">
                <label for="center-name-ar" :class="labelClasses">
                    الاسم بالعربية
                </label>
                <input
                    id="center-name-ar"
                    v-model="form.name_ar"
                    type="text"
                    :class="[
                        inputClasses,
                        form.errors.name_ar
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name_ar"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name_ar }}
                </p>
            </div>

            <!-- Name EN -->
            <div class="flex flex-col gap-1.5">
                <label for="center-name-en" :class="labelClasses">
                    الاسم بالإنجليزية
                </label>
                <input
                    id="center-name-en"
                    v-model="form.name_en"
                    type="text"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.name_en
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name_en"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name_en }}
                </p>
                <!-- WHY: The slug is created once and never changes, so public URLs stay stable. -->
                <p
                    v-if="isEditing && center"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ center.slug }}</span
                    >
                </p>
            </div>

            <!-- Governorate -->
            <div class="flex flex-col gap-1.5">
                <label for="center-governorate" :class="labelClasses"
                    >المحافظة</label
                >
                <select
                    id="center-governorate"
                    v-model="form.governorate_id"
                    :class="[
                        inputClasses,
                        'cursor-pointer',
                        form.errors.governorate_id
                            ? 'border-error'
                            : 'border-sand-tint',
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
                <p
                    v-if="form.errors.governorate_id"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.governorate_id }}
                </p>
            </div>

            <!-- Address -->
            <div class="flex flex-col gap-1.5">
                <label for="center-address" :class="labelClasses"
                    >العنوان</label
                >
                <input
                    id="center-address"
                    v-model="form.address"
                    type="text"
                    :class="[
                        inputClasses,
                        form.errors.address
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.address"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.address }}
                </p>
            </div>

            <!-- Phone + WhatsApp -->
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="center-phone" :class="labelClasses"
                        >الهاتف</label
                    >
                    <input
                        id="center-phone"
                        v-model="form.phone"
                        type="tel"
                        dir="ltr"
                        placeholder="0225740000"
                        :class="[
                            inputClasses,
                            form.errors.phone
                                ? 'border-error'
                                : 'border-sand-tint',
                        ]"
                    />
                    <p
                        v-if="form.errors.phone"
                        role="alert"
                        class="text-body-sm text-error"
                    >
                        {{ form.errors.phone }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="center-whatsapp" :class="labelClasses"
                        >واتساب</label
                    >
                    <input
                        id="center-whatsapp"
                        v-model="form.whatsapp_number"
                        type="tel"
                        dir="ltr"
                        placeholder="+201001234567"
                        :class="[
                            inputClasses,
                            form.errors.whatsapp_number
                                ? 'border-error'
                                : 'border-sand-tint',
                        ]"
                    />
                    <p
                        v-if="form.errors.whatsapp_number"
                        role="alert"
                        class="text-body-sm text-error"
                    >
                        {{ form.errors.whatsapp_number }}
                    </p>
                </div>
            </div>

            <!-- Website -->
            <div class="flex flex-col gap-1.5">
                <label for="center-website" :class="labelClasses"
                    >الموقع الإلكتروني</label
                >
                <input
                    id="center-website"
                    v-model="form.website_url"
                    type="url"
                    dir="ltr"
                    placeholder="https://example.com"
                    :class="[
                        inputClasses,
                        form.errors.website_url
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.website_url"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.website_url }}
                </p>
            </div>

            <!-- ISO 17025 -->
            <div
                class="flex flex-col gap-space-sm rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex items-center justify-between">
                    <div class="flex flex-col">
                        <span :class="labelClasses">معتمد ISO 17025</span>
                        <span class="text-body-sm text-ink-muted">
                            اعتماد معامل المعايرة والاختبار
                        </span>
                    </div>
                    <AppSwitch
                        v-model="form.is_iso_17025"
                        label="معتمد ISO 17025"
                    />
                </div>

                <div v-if="form.is_iso_17025" class="flex flex-col gap-1.5">
                    <label for="center-iso-number" :class="labelClasses"
                        >رقم الاعتماد</label
                    >
                    <input
                        id="center-iso-number"
                        v-model="form.iso_accreditation_number"
                        type="text"
                        dir="ltr"
                        :class="[
                            inputClasses,
                            form.errors.iso_accreditation_number
                                ? 'border-error'
                                : 'border-sand-tint',
                        ]"
                    />
                    <p
                        v-if="form.errors.iso_accreditation_number"
                        role="alert"
                        class="text-body-sm text-error"
                    >
                        {{ form.errors.iso_accreditation_number }}
                    </p>
                </div>
            </div>

            <!-- Sort order -->
            <div class="flex flex-col gap-1.5">
                <label for="center-sort" :class="labelClasses">الترتيب</label>
                <input
                    id="center-sort"
                    :value="form.sort_order"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.sort_order
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                    @input="onSortInput"
                />
                <p
                    v-if="form.errors.sort_order"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.sort_order }}
                </p>
            </div>

            <!-- Active switch -->
            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّل</span>
                    <span class="text-body-sm text-ink-muted">
                        المركز المعطّل لا يظهر للزوار
                    </span>
                </div>
                <AppSwitch v-model="form.is_active" label="تفعيل المركز" />
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                @click="emit('close')"
            >
                إلغاء
            </button>
            <button
                type="submit"
                form="center-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
