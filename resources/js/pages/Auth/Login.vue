<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
});

// WHY: vue-tsc treats this Inertia form as a ref inside the template.
// Writable computeds keep v-model typed without that unwrap.
const email = computed({
    get: () => form.email,
    set: (value: string) => {
        form.email = value;
    },
});

const password = computed({
    get: () => form.password,
    set: (value: string) => {
        form.password = value;
    },
});

const emailError = computed(() => form.errors.email);
const passwordError = computed(() => form.errors.password);
const processing = computed(() => form.processing);

function submit(): void {
    form.post('/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
}
</script>

<template>
    <AuthLayout
        title="تسجيل الدخول"
        heading="تسجيل الدخول"
        subtitle="سجّل دخولك للوصول إلى سوق المعدات المساحية والشبكة الهندسية"
    >
        <form
            class="flex flex-col space-y-5"
            novalidate
            @submit.prevent="submit"
        >
            <div class="flex flex-col space-y-1.5">
                <div class="flex items-center justify-between">
                    <label
                        for="accountEmail"
                        class="font-mono text-label-code-md text-secondary"
                    >
                        البريد الإلكتروني
                    </label>
                    <span
                        class="font-mono text-label-code-sm text-survey-orange"
                        dir="ltr"
                    >
                        FIELD_ID: USR_EMAIL
                    </span>
                </div>

                <div class="relative flex items-center">
                    <!-- WHY: Material Symbols forces direction: ltr, which flips start-* to the physical left. -->
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        mail
                    </span>
                    <input
                        id="accountEmail"
                        v-model="email"
                        type="email"
                        name="email"
                        autocomplete="username"
                        required
                        placeholder="name@engineering-firm.com"
                        class="h-12 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-4 text-start text-body-md text-on-surface transition-colors placeholder:text-start placeholder:text-secondary/50 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none"
                        :class="
                            emailError ? 'border-error' : 'border-sand-tint'
                        "
                    />
                </div>

                <p
                    v-if="emailError"
                    role="alert"
                    class="flex items-center gap-1.5 pt-0.5 text-body-sm text-error"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >error</span
                    >
                    <span>{{ emailError }}</span>
                </p>
            </div>

            <div class="flex flex-col space-y-1.5">
                <div class="flex items-center justify-between">
                    <label
                        for="accountPassword"
                        class="font-mono text-label-code-md text-secondary"
                    >
                        كلمة المرور
                    </label>
                    <span
                        class="font-mono text-label-code-sm text-secondary"
                        dir="ltr"
                    >
                        AES-256
                    </span>
                </div>

                <div class="relative flex items-center">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary [direction:rtl]!"
                    >
                        lock
                    </span>
                    <input
                        id="accountPassword"
                        v-model="password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="current-password"
                        required
                        placeholder="أدخل كلمة المرور الخاصة بك"
                        class="h-12 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-11 text-start text-body-md text-on-surface transition-colors placeholder:text-start placeholder:text-secondary/50 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none"
                        :class="
                            passwordError ? 'border-error' : 'border-sand-tint'
                        "
                    />
                    <button
                        type="button"
                        class="absolute end-3 flex items-center justify-center rounded p-1 text-secondary transition-colors hover:text-on-surface"
                        :aria-label="
                            showPassword
                                ? 'إخفاء كلمة المرور'
                                : 'إظهار كلمة المرور'
                        "
                        @click="showPassword = !showPassword"
                    >
                        <span class="material-symbols-outlined text-[20px]">
                            {{ showPassword ? 'visibility_off' : 'visibility' }}
                        </span>
                    </button>
                </div>

                <p
                    v-if="passwordError"
                    role="alert"
                    class="flex items-center gap-1.5 pt-0.5 text-body-sm text-error"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >error</span
                    >
                    <span>{{ passwordError }}</span>
                </p>
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="mt-1 flex h-11 w-full items-center justify-center gap-2 rounded bg-survey-orange px-6 text-body-md font-bold text-on-primary transition-colors hover:bg-survey-orange-hover disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span
                    v-if="processing"
                    class="h-4 w-4 animate-spin rounded-full border-2 border-on-primary/30 border-t-on-primary"
                />
                <span>
                    {{ processing ? 'جارٍ التحقق...' : 'تسجيل الدخول' }}
                </span>
                <span
                    v-if="!processing"
                    class="material-symbols-outlined text-[20px] rtl:-scale-x-100"
                >
                    login
                </span>
            </button>
        </form>

        <p class="mt-8 text-center text-body-md text-secondary">
            مهندس أو مزوّد جديد؟
            <Link href="/register" class="font-semibold text-survey-orange">
                أنشئ حساباً معتمداً الآن
            </Link>
        </p>
    </AuthLayout>
</template>
