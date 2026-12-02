<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps<{
    organizationTypes: { id: number; name_ar: string }[];
    governorates: { id: number; name_ar: string }[];
}>();

const step = ref<1 | 2>(1);
const showPassword = ref(false);
const showConfirmation = ref(false);

const accountType = ref<'individual' | 'organization' | ''>('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const terms = ref(false);
const fullName = ref('');
const professionalTitle = ref('');
const organizationName = ref('');
const organizationTypeId = ref<number | ''>('');
const governorateId = ref<number | ''>('');
const about = ref('');
const addressText = ref('');
const websiteUrl = ref('');
const whatsappNumber = ref('');

const form = useForm({
    account_type: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
    full_name: '',
    professional_title: '',
    name: '',
    organization_type_id: '' as number | '',
    governorate_id: '' as number | '',
    about: '',
    address_text: '',
    website_url: '',
    whatsapp_number: '',
});

const processing = computed(() => form.processing);
const emailError = computed(() => form.errors.email);
const passwordError = computed(() => form.errors.password);
const termsError = computed(() => form.errors.terms);
const fullNameError = computed(() => form.errors.full_name);
const nameError = computed(() => form.errors.name);
const organizationTypeError = computed(() => form.errors.organization_type_id);
const governorateError = computed(() => form.errors.governorate_id);
const websiteError = computed(() => form.errors.website_url);
const addressError = computed(() => form.errors.address_text);
const accountTypeError = computed(() => form.errors.account_type);

const strength = computed(() => {
    const value = password.value;
    let score = 0;

    if (value.length >= 6) {
        score += 1;
    }
    if (value.length >= 10) {
        score += 1;
    }
    if (/[A-Z]/.test(value) && /[0-9]/.test(value)) {
        score += 1;
    }
    if (/[^A-Za-z0-9]/.test(value)) {
        score += 1;
    }

    return value.length === 0 ? 0 : score;
});

const strengthLabel = computed(() => {
    if (password.value.length === 0) {
        return 'غير مكتملة';
    }
    if (strength.value <= 1) {
        return 'ضعيفة جداً';
    }
    if (strength.value === 2) {
        return 'متوسطة';
    }
    if (strength.value === 3) {
        return 'جيدة';
    }

    return 'قوية وموثوقة';
});

function continueToDetails(): void {
    if (accountType.value === '') {
        return;
    }

    step.value = 2;
}

function submit(): void {
    form.account_type = accountType.value;
    form.email = email.value;
    form.password = password.value;
    form.password_confirmation = passwordConfirmation.value;
    form.terms = terms.value;
    form.full_name = fullName.value;
    form.professional_title = professionalTitle.value;
    form.name = organizationName.value;
    form.organization_type_id = organizationTypeId.value;
    form.governorate_id = governorateId.value;
    form.about = about.value;
    form.address_text = addressText.value;
    form.website_url = websiteUrl.value;
    form.whatsapp_number = whatsappNumber.value;

    form.post('/register', {
        onFinish: () => {
            password.value = '';
            passwordConfirmation.value = '';
            form.reset('password', 'password_confirmation');
        },
    });
}
</script>

<template>
    <AuthLayout
        title="إنشاء حساب جديد"
        heading="إنشاء حساب جديد"
        subtitle="انضم لمجتمع المساحين، المهندسين، ومقاولي البنية التحتية في مصر"
    >
        <div v-if="step === 1" class="space-y-4">
            <p class="text-body-sm text-secondary">اختر نوع الحساب للمتابعة.</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    class="rounded-md border-2 p-4 text-start transition-colors"
                    :class="
                        accountType === 'individual'
                            ? 'border-survey-orange bg-survey-orange/5'
                            : 'border-sand-tint bg-surface-container-low'
                    "
                    @click="accountType = 'individual'"
                >
                    <span class="material-symbols-outlined text-survey-orange"
                        >person</span
                    >
                    <span
                        class="mt-2 block text-body-md font-bold text-on-surface"
                        >فرد</span
                    >
                    <span class="mt-1 block text-body-sm text-secondary">
                        مهندس أو مساح مستقل
                    </span>
                </button>
                <button
                    type="button"
                    class="rounded-md border-2 p-4 text-start transition-colors"
                    :class="
                        accountType === 'organization'
                            ? 'border-survey-orange bg-survey-orange/5'
                            : 'border-sand-tint bg-surface-container-low'
                    "
                    @click="accountType = 'organization'"
                >
                    <span class="material-symbols-outlined text-survey-orange"
                        >apartment</span
                    >
                    <span
                        class="mt-2 block text-body-md font-bold text-on-surface"
                        >جهة</span
                    >
                    <span class="mt-1 block text-body-sm text-secondary">
                        مكتب، شركة، أو تاجر معدات
                    </span>
                </button>
            </div>
            <p
                v-if="accountTypeError"
                role="alert"
                class="text-body-sm text-error"
            >
                {{ accountTypeError }}
            </p>
            <button
                type="button"
                class="flex h-11 w-full items-center justify-center rounded bg-survey-orange text-body-md font-bold text-on-primary disabled:opacity-60"
                :disabled="accountType === ''"
                @click="continueToDetails"
            >
                متابعة
            </button>
        </div>

        <form v-else class="space-y-4" novalidate @submit.prevent="submit">
            <div v-if="accountType === 'individual'">
                <label
                    for="fullName"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    الاسم الكامل
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        person
                    </span>
                    <input
                        id="fullName"
                        v-model="fullName"
                        type="text"
                        required
                        placeholder="م. أحمد الشناوي"
                        class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                        :class="
                            fullNameError ? 'border-error' : 'border-sand-tint'
                        "
                    />
                </div>
                <p
                    v-if="fullNameError"
                    role="alert"
                    class="pt-1 text-body-sm text-error"
                >
                    {{ fullNameError }}
                </p>
            </div>

            <div v-else class="space-y-4">
                <div>
                    <label
                        for="organizationName"
                        class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                    >
                        اسم الشركة
                    </label>
                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                        >
                            apartment
                        </span>
                        <input
                            id="organizationName"
                            v-model="organizationName"
                            type="text"
                            required
                            placeholder="مكتب دلتا للمساحة"
                            class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                            :class="
                                nameError ? 'border-error' : 'border-sand-tint'
                            "
                        />
                    </div>
                    <p
                        v-if="nameError"
                        role="alert"
                        class="pt-1 text-body-sm text-error"
                    >
                        {{ nameError }}
                    </p>
                </div>
                <div>
                    <label
                        for="organizationType"
                        class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                    >
                        نوع الشركة
                    </label>
                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                        >
                            corporate_fare
                        </span>
                        <select
                            id="organizationType"
                            v-model="organizationTypeId"
                            class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                            :class="
                                organizationTypeError
                                    ? 'border-error'
                                    : 'border-sand-tint'
                            "
                        >
                            <option value="">اختر نوع الشركة</option>
                            <option
                                v-for="type in organizationTypes"
                                :key="type.id"
                                :value="type.id"
                            >
                                {{ type.name_ar }}
                            </option>
                        </select>
                    </div>
                    <p
                        v-if="organizationTypeError"
                        role="alert"
                        class="pt-1 text-body-sm text-error"
                    >
                        {{ organizationTypeError }}
                    </p>
                </div>
            </div>

            <div>
                <label
                    for="registerEmail"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    البريد الإلكتروني
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        mail
                    </span>
                    <input
                        id="registerEmail"
                        v-model="email"
                        type="email"
                        required
                        autocomplete="username"
                        placeholder="eng.ahmed@domain.com"
                        class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-start text-body-sm text-on-surface placeholder:text-start focus:border-survey-orange focus:outline-none"
                        :class="
                            emailError ? 'border-error' : 'border-sand-tint'
                        "
                    />
                </div>
                <p
                    v-if="emailError"
                    role="alert"
                    class="pt-1 text-body-sm text-error"
                >
                    {{ emailError }}
                </p>
            </div>

            <div>
                <label
                    for="governorate"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    المحافظة
                    <span
                        v-if="accountType === 'individual'"
                        class="text-secondary"
                    >
                        (اختياري)
                    </span>
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        location_on
                    </span>
                    <select
                        id="governorate"
                        v-model="governorateId"
                        class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                        :class="
                            governorateError
                                ? 'border-error'
                                : 'border-sand-tint'
                        "
                    >
                        <option value="">كل المحافظات</option>
                        <option
                            v-for="governorate in governorates"
                            :key="governorate.id"
                            :value="governorate.id"
                        >
                            {{ governorate.name_ar }}
                        </option>
                    </select>
                </div>
                <p
                    v-if="governorateError"
                    role="alert"
                    class="pt-1 text-body-sm text-error"
                >
                    {{ governorateError }}
                </p>
            </div>

            <div v-if="accountType === 'individual'">
                <label
                    for="professionalTitle"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    المسمى المهني (اختياري)
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        badge
                    </span>
                    <input
                        id="professionalTitle"
                        v-model="professionalTitle"
                        type="text"
                        class="h-11 w-full rounded border-[1.5px] border-sand-tint bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                    />
                </div>
            </div>

            <div v-else class="space-y-4">
                <div>
                    <label
                        for="about"
                        class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                    >
                        نبذة (اختياري)
                    </label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-2.5 text-[20px] text-secondary [direction:rtl]!"
                        >
                            notes
                        </span>
                        <textarea
                            id="about"
                            v-model="about"
                            rows="3"
                            class="w-full rounded border-[1.5px] border-sand-tint bg-surface-container-low py-2 ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                        />
                    </div>
                </div>
                <div>
                    <label
                        for="addressText"
                        class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                    >
                        العنوان
                    </label>
                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                        >
                            home_pin
                        </span>
                        <input
                            id="addressText"
                            v-model="addressText"
                            type="text"
                            required
                            placeholder="شارع التحرير، القاهرة"
                            class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                            :class="
                                addressError
                                    ? 'border-error'
                                    : 'border-sand-tint'
                            "
                        />
                    </div>
                    <p
                        v-if="addressError"
                        role="alert"
                        class="pt-1 text-body-sm text-error"
                    >
                        {{ addressError }}
                    </p>
                </div>
                <div>
                    <label
                        for="websiteUrl"
                        class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                    >
                        الموقع الإلكتروني (اختياري)
                    </label>
                    <div class="relative flex items-center">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                        >
                            language
                        </span>
                        <input
                            id="websiteUrl"
                            v-model="websiteUrl"
                            type="url"
                            placeholder="https://company.com"
                            class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-3 text-start text-body-sm text-on-surface placeholder:text-start focus:border-survey-orange focus:outline-none"
                            :class="
                                websiteError
                                    ? 'border-error'
                                    : 'border-sand-tint'
                            "
                        />
                    </div>
                    <p
                        v-if="websiteError"
                        role="alert"
                        class="pt-1 text-body-sm text-error"
                    >
                        {{ websiteError }}
                    </p>
                </div>
            </div>

            <div>
                <label
                    for="whatsappNumber"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    واتساب (اختياري)
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        chat
                    </span>
                    <input
                        id="whatsappNumber"
                        v-model="whatsappNumber"
                        type="text"
                        placeholder="01xxxxxxxxx"
                        class="h-11 w-full rounded border-[1.5px] border-sand-tint bg-surface-container-low ps-11 pe-3 text-start text-body-sm text-on-surface placeholder:text-start focus:border-survey-orange focus:outline-none"
                    />
                </div>
            </div>

            <div>
                <label
                    for="registerPassword"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    كلمة المرور
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        lock
                    </span>
                    <input
                        id="registerPassword"
                        v-model="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        class="h-11 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-11 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                        :class="
                            passwordError ? 'border-error' : 'border-sand-tint'
                        "
                    />
                    <button
                        type="button"
                        class="absolute end-3 top-2.5 text-secondary"
                        @click="showPassword = !showPassword"
                    >
                        <span class="material-symbols-outlined text-[20px]">
                            {{ showPassword ? 'visibility_off' : 'visibility' }}
                        </span>
                    </button>
                </div>
                <div class="mt-2 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span
                            class="font-mono text-label-code-sm text-secondary"
                        >
                            قوة كلمة المرور:
                        </span>
                        <span
                            class="font-mono text-label-code-sm font-semibold"
                        >
                            {{ strengthLabel }}
                        </span>
                    </div>
                    <div class="grid h-1.5 grid-cols-4 gap-1.5">
                        <span
                            v-for="bar in 4"
                            :key="bar"
                            class="rounded-full"
                            :class="
                                strength >= bar
                                    ? 'bg-survey-orange'
                                    : 'bg-surface-container-high'
                            "
                        />
                    </div>
                </div>
                <p
                    v-if="passwordError"
                    role="alert"
                    class="pt-1 text-body-sm text-error"
                >
                    {{ passwordError }}
                </p>
            </div>

            <div>
                <label
                    for="confirmPassword"
                    class="mb-1.5 block font-mono text-label-code-md text-on-surface"
                >
                    تأكيد كلمة المرور
                </label>
                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        lock
                    </span>
                    <input
                        id="confirmPassword"
                        v-model="passwordConfirmation"
                        :type="showConfirmation ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        class="h-11 w-full rounded border-[1.5px] border-sand-tint bg-surface-container-low ps-11 pe-11 text-body-sm text-on-surface focus:border-survey-orange focus:outline-none"
                    />
                    <button
                        type="button"
                        class="absolute end-3 top-2.5 text-secondary"
                        @click="showConfirmation = !showConfirmation"
                    >
                        <span class="material-symbols-outlined text-[20px]">
                            {{
                                showConfirmation
                                    ? 'visibility_off'
                                    : 'visibility'
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <label
                class="flex items-start gap-2.5 pt-1 text-body-sm text-secondary"
            >
                <input
                    v-model="terms"
                    type="checkbox"
                    class="mt-0.5 accent-survey-orange"
                />
                <span>
                    أوافق على شروط الخدمة والاعتماد المساحي وسياسة الخصوصية
                    وحماية البيانات
                </span>
            </label>
            <p v-if="termsError" role="alert" class="text-body-sm text-error">
                {{ termsError }}
            </p>

            <button
                type="submit"
                :disabled="processing"
                class="flex h-11 w-full items-center justify-center gap-2 rounded bg-survey-orange text-body-md font-bold text-on-primary disabled:opacity-60"
            >
                <span class="material-symbols-outlined text-[20px]"
                    >person_add</span
                >
                {{
                    processing ? 'جارٍ إنشاء الحساب...' : 'إنشاء الحساب المساحي'
                }}
            </button>
        </form>

        <p class="mt-6 text-center text-body-sm text-secondary">
            لديك حساب مسجل بالفعل؟
            <Link href="/login" class="font-semibold text-survey-orange">
                تسجيل الدخول
            </Link>
        </p>
    </AuthLayout>
</template>
