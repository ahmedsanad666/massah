<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const page = usePage();
const email = computed(() => page.props.auth.user?.email ?? '');
const flashError = computed(() => page.props.flash.error ?? '');
const flashSuccess = computed(() => page.props.flash.success ?? '');

const form = useForm({});
const processing = computed(() => form.processing);

function resend(): void {
    form.post('/email/verification-notification');
}
</script>

<template>
    <AuthLayout
        title="تأكيد البريد الإلكتروني"
        heading="تأكيد البريد الإلكتروني"
        subtitle="أرسلنا رابط التأكيد إلى بريدك. افتح الرسالة لإكمال الحساب."
    >
        <div class="space-y-5">
            <p class="text-body-md text-secondary">
                الرابط صالح لمدة ساعة ويستخدم معرّف الحساب العام، وليس الرقم
                الداخلي.
            </p>
            <p
                v-if="email"
                class="rounded border border-sand-tint bg-surface-container-low px-3 py-2 font-mono text-body-sm text-on-surface"
                dir="ltr"
            >
                {{ email }}
            </p>
            <p
                v-if="flashError"
                role="alert"
                class="rounded border border-error bg-error-container px-3 py-2 text-body-sm text-on-error-container"
            >
                {{ flashError }}
            </p>
            <p
                v-if="flashSuccess"
                role="status"
                class="rounded border border-verified-green bg-surface-container-low px-3 py-2 text-body-sm text-on-surface"
            >
                {{ flashSuccess }}
            </p>
            <button
                type="button"
                class="flex h-11 w-full items-center justify-center rounded bg-survey-orange text-body-md font-bold text-on-primary disabled:opacity-60"
                :disabled="processing"
                @click="resend"
            >
                {{ processing ? 'جارٍ الإرسال...' : 'إعادة إرسال الرابط' }}
            </button>
        </div>
    </AuthLayout>
</template>
