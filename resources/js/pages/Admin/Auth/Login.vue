<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
});

function submit(): void {
    form.post('/admin/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
}
</script>

<template>
    <Head title="دخول لوحة الإدارة" />

    <div
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-surface p-gutter-mobile font-sans text-on-surface antialiased md:p-gutter"
    >
        <!-- Top Survey Orange Horizon Bar -->
        <div class="fixed inset-x-0 top-0 z-50 h-1 bg-survey-orange" />

        <!-- 24px Survey Dot Pattern Backdrop -->
        <div class="dot-pattern pointer-events-none fixed inset-0" />

        <!-- Geodetic Coordinate Stamps (Desktop) -->

        <div
            class="pointer-events-none absolute end-10 bottom-8 hidden items-center gap-2 font-mono text-label-code-sm text-secondary/65 select-none xl:flex"
            dir="ltr"
        >
            <span class="text-survey-orange">◆</span>
            <span>STATION REF: EGY-SURV-MSH-01</span>
            <span class="text-outline-variant">•</span>
            <span>ADMIN_GUARD</span>
        </div>

        <!-- Centered Admin Login Card -->
        <main class="relative z-20 w-full max-w-[440px] py-8">
            <div
                class="relative rounded-md border-2 border-sand-tint bg-surface-container-lowest p-8 shadow-card-hover sm:p-10"
            >
                <!-- Top Cadastral Ticks Ribbon -->
                <div
                    class="pointer-events-none absolute inset-x-6 -top-3 flex items-center justify-between rounded-full border border-sand-tint bg-surface-container-high/90 px-3 py-0.5 font-mono text-label-code-sm text-secondary/60 backdrop-blur-sm select-none"
                    dir="ltr"
                >
                    <span>0.00m</span>
                    <span>•</span>
                    <span>25.00m</span>
                    <span>•</span>
                    <span>50.00m</span>
                    <span>•</span>
                    <span>75.00m</span>
                    <span>•</span>
                    <span>100.00m</span>
                </div>

                <!-- Brand Block -->
                <div class="mt-2 mb-6 flex flex-col items-center text-center">
                    <div
                        class="group flex items-center justify-center gap-1.5 select-none"
                    >
                        <span
                            class="text-headline-lg font-bold tracking-tight text-on-surface transition-colors group-hover:text-primary"
                        >
                            مَسّاح
                        </span>
                        <span
                            class="text-headline-lg text-survey-orange transition-transform duration-300 group-hover:rotate-45"
                        >
                            ◆
                        </span>
                    </div>
                </div>

                <!-- Card Heading -->
                <div class="mb-8 text-center">
                    <h1
                        class="mb-1.5 text-headline-md font-semibold text-on-surface"
                    >
                        دخول لوحة الإدارة
                    </h1>
                    <p class="text-body-sm text-secondary">
                        للمشرفين والمسؤولين المصرح لهم فقط
                    </p>
                </div>

                <!-- Login Form -->
                <form
                    class="flex flex-col space-y-5"
                    novalidate
                    @submit.prevent="submit"
                >
                    <!-- Email Field -->
                    <div class="flex flex-col space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label
                                for="adminEmail"
                                class="flex items-center gap-1 text-body-sm font-semibold text-on-surface"
                            >
                                <span>البريد الإلكتروني </span>
                                <span
                                    class="font-mono text-label-code-sm text-survey-orange"
                                    >*</span
                                >
                            </label>
                            <span
                                class="font-mono text-label-code-sm text-secondary/65"
                                dir="ltr"
                            >
                                ID_LOGIN
                            </span>
                        </div>

                        <div class="relative flex items-center">
                            <span
                                class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary"
                            >
                                mail
                            </span>
                            <input
                                id="adminEmail"
                                v-model="form.email"
                                type="email"
                                name="email"
                                autocomplete="username"
                                required
                                dir="ltr"
                                placeholder="admin@massah.test"
                                class="h-12 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-4 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none"
                                :class="
                                    form.errors.email
                                        ? 'border-error'
                                        : 'border-sand-tint'
                                "
                            />
                        </div>

                        <p
                            v-if="form.errors.email"
                            role="alert"
                            class="flex items-center gap-1.5 pt-0.5 text-body-sm text-error"
                        >
                            <span class="material-symbols-outlined text-[16px]"
                                >error</span
                            >
                            <span>{{ form.errors.email }}</span>
                        </p>
                    </div>

                    <!-- Password Field -->
                    <div class="flex flex-col space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label
                                for="adminPassword"
                                class="flex items-center gap-1 text-body-sm font-semibold text-on-surface"
                            >
                                <span>كلمة المرور</span>
                                <span
                                    class="font-mono text-label-code-sm text-survey-orange"
                                    >*</span
                                >
                            </label>
                            <span
                                class="font-mono text-label-code-sm text-secondary/65"
                                dir="ltr"
                            >
                                PASSKEY_AUTH
                            </span>
                        </div>

                        <div class="relative flex items-center">
                            <span
                                class="material-symbols-outlined pointer-events-none absolute start-3.5 text-[20px] text-secondary"
                            >
                                lock
                            </span>
                            <input
                                id="adminPassword"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                autocomplete="current-password"
                                required
                                placeholder="أدخل كلمة المرور"
                                class="h-12 w-full rounded border-[1.5px] bg-surface-container-low ps-11 pe-11 text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none"
                                :class="
                                    form.errors.password
                                        ? 'border-error'
                                        : 'border-sand-tint'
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
                                <span
                                    class="material-symbols-outlined text-[20px]"
                                >
                                    {{
                                        showPassword
                                            ? 'visibility_off'
                                            : 'visibility'
                                    }}
                                </span>
                            </button>
                        </div>

                        <p
                            v-if="form.errors.password"
                            role="alert"
                            class="flex items-center gap-1.5 pt-0.5 text-body-sm text-error"
                        >
                            <span class="material-symbols-outlined text-[16px]"
                                >error</span
                            >
                            <span>{{ form.errors.password }}</span>
                        </p>
                    </div>

                    <!-- Submit Button (44px height per Design System) -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-11 w-full items-center justify-center gap-2 rounded bg-survey-orange px-6 text-body-md font-bold text-on-primary transition-colors hover:bg-survey-orange-hover disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span
                                v-if="form.processing"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-on-primary/30 border-t-on-primary"
                            />
                            <span
                                v-else
                                class="material-symbols-outlined text-[20px]"
                            >
                                login
                            </span>
                            <span>
                                {{
                                    form.processing
                                        ? 'جارٍ التحقق...'
                                        : 'تسجيل الدخول للنظام'
                                }}
                            </span>
                        </button>
                    </div>
                </form>

                <!-- Card Footer -->
                <div
                    class="mt-6 flex items-center justify-between border-t border-dashed border-sand-tint pt-4 text-body-sm text-secondary"
                >
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1 transition-colors hover:text-on-surface"
                    >
                        <span
                            class="material-symbols-outlined text-[16px] rtl:rotate-180"
                            >arrow_back</span
                        >
                        <span>العودة للموقع</span>
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>
