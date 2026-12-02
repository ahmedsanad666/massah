<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import BrandMediaField from '@/Components/Admin/Settings/BrandMediaField.vue';
import {
    inputClass,
    textareaClass,
} from '@/Components/Admin/Settings/fieldClasses';
import LocaleTabs from '@/Components/Admin/Settings/LocaleTabs.vue';
import PhoneField from '@/Components/Admin/Settings/PhoneField.vue';
import SettingsField from '@/Components/Admin/Settings/SettingsField.vue';
import SettingsIconInput from '@/Components/Admin/Settings/SettingsIconInput.vue';
import SettingsSection from '@/Components/Admin/Settings/SettingsSection.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type {
    SettingsFormData,
    SettingsLocale,
    SettingsPageData,
    SettingsTextValues,
} from '@/types';

const props = defineProps<{
    settings: SettingsPageData;
}>();

// Server sends null for blank values; the form works with plain strings.
function buildDefaults(): SettingsFormData {
    const text = Object.fromEntries(
        Object.entries(props.settings.values).map(([key, value]) => [
            key,
            value ?? '',
        ]),
    ) as { [K in keyof SettingsTextValues]: string };

    return {
        ...text,
        logo: null,
        favicon: null,
        og_image: null,
        remove_logo: false,
        remove_favicon: false,
        remove_og_image: false,
    };
}

// WHY: URLs with `//` are kept out of template attributes; vue-tsc mis-reads them and reports bogus errors.
const placeholders = {
    facebook: 'https://www.facebook.com/massah',
    instagram: 'https://www.instagram.com/massah',
    youtube: 'https://www.youtube.com/@massah',
    x: 'https://x.com/massah',
} as const;

const form = useForm<SettingsFormData>(buildDefaults());

// After a save Inertia sends fresh props; make them the new baseline and clear picked files.
watch(
    () => props.settings,
    () => {
        form.defaults(buildDefaults());
        form.reset();
    },
);

// One language switch drives both translated cards (General and SEO).
const locale = ref<SettingsLocale>('ar');

const localeErrors = computed<Record<SettingsLocale, boolean>>(() => {
    const keys = Object.keys(form.errors);

    return {
        ar: keys.some((key) => key.endsWith('_ar')),
        en: keys.some((key) => key.endsWith('_en')),
    };
});

// Typed keys for the active language, e.g. `site_name_ar`.
const keys = computed(() => ({
    siteName: `site_name_${locale.value}` as const,
    slogan: `slogan_${locale.value}` as const,
    address: `address_${locale.value}` as const,
    metaTitle: `meta_title_${locale.value}` as const,
    metaDescription: `meta_description_${locale.value}` as const,
    metaKeywords: `meta_keywords_${locale.value}` as const,
}));

const isArabic = computed(() => locale.value === 'ar');
const textDir = computed(() => (isArabic.value ? 'rtl' : 'ltr'));

// Search-result preview shows the real host after mount (SSR-safe).
const host = ref('massah.com');
onMounted(() => {
    host.value = window.location.host;
});

const previewTitle = computed(
    () => form[keys.value.metaTitle] || form[keys.value.siteName] || 'العنوان',
);
const previewDescription = computed(
    () => form[keys.value.metaDescription] || 'وصف الصفحة يظهر هنا.',
);

function submit(): void {
    form.transform((data) => {
        // WHY: A null file would be sent as an empty string; leave the key out instead.
        const payload: Record<string, unknown> = { ...data };

        for (const key of ['logo', 'favicon', 'og_image'] as const) {
            if (payload[key] === null) {
                delete payload[key];
            }
        }

        return payload as SettingsFormData;
    }).post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
        onError: () => {
            // Jump to the language that has the problem when the open one is fine.
            if (!localeErrors.value[locale.value]) {
                locale.value = localeErrors.value.ar ? 'ar' : 'en';
            }
        },
    });
}

function handleLogout(): void {
    router.post('/admin/logout');
}
</script>

<template>
    <AdminLayout
        title="إعدادات الموقع"
        active-nav="settings"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'إعدادات الموقع' },
        ]"
        @logout="handleLogout"
    >
        <!-- Page header -->
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span
                    class="text-[22px] leading-none font-bold text-survey-orange"
                    aria-hidden="true"
                    >◆</span
                >
                <h1
                    class="text-headline-md leading-tight font-semibold tracking-tight text-ink"
                >
                    إعدادات الموقع
                </h1>
            </div>
            <p class="text-body-sm text-ink-muted">
                بيانات التواصل والهوية البصرية وإعدادات محركات البحث بالعربية
                والإنجليزية
            </p>
        </div>

        <form
            id="settings-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- General (translated) -->
            <SettingsSection
                title="البيانات العامة"
                description="اسم الموقع والشعار النصي والعنوان في كل لغة"
            >
                <template #actions>
                    <LocaleTabs v-model="locale" :errors="localeErrors" />
                </template>

                <div class="grid gap-space-md md:grid-cols-2">
                    <SettingsField
                        label="اسم الموقع"
                        for="site-name"
                        :error="form.errors[keys.siteName]"
                    >
                        <input
                            id="site-name"
                            v-model="form[keys.siteName]"
                            type="text"
                            :dir="textDir"
                            :class="inputClass(form.errors[keys.siteName])"
                        />
                    </SettingsField>
                    <SettingsField
                        label="الشعار النصي"
                        for="site-slogan"
                        :error="form.errors[keys.slogan]"
                    >
                        <input
                            id="site-slogan"
                            v-model="form[keys.slogan]"
                            type="text"
                            :dir="textDir"
                            :class="inputClass(form.errors[keys.slogan])"
                        />
                    </SettingsField>
                </div>

                <SettingsField
                    label="العنوان"
                    for="site-address"
                    :error="form.errors[keys.address]"
                >
                    <textarea
                        id="site-address"
                        v-model="form[keys.address]"
                        rows="3"
                        :dir="textDir"
                        :class="textareaClass(form.errors[keys.address])"
                    />
                </SettingsField>
            </SettingsSection>

            <!-- Contact -->
            <SettingsSection title="التواصل">
                <div class="grid gap-space-md md:grid-cols-2">
                    <SettingsField
                        label="البريد الإلكتروني"
                        for="support-email"
                        :error="form.errors.support_email"
                    >
                        <SettingsIconInput
                            id="support-email"
                            v-model="form.support_email"
                            icon="mail"
                            type="email"
                            placeholder="hello@massah.com"
                            :error="form.errors.support_email"
                        />
                    </SettingsField>
                    <SettingsField
                        label="الهاتف"
                        for="phone"
                        :error="form.errors.phone"
                    >
                        <PhoneField
                            id="phone"
                            v-model="form.phone"
                            placeholder="100 123 4567"
                            :error="form.errors.phone"
                        />
                    </SettingsField>
                    <SettingsField
                        label="واتساب"
                        for="whatsapp"
                        :error="form.errors.whatsapp_number"
                    >
                        <PhoneField
                            id="whatsapp"
                            v-model="form.whatsapp_number"
                            placeholder="100 123 4567"
                            :error="form.errors.whatsapp_number"
                        />
                    </SettingsField>
                </div>
            </SettingsSection>

            <!-- Social -->
            <SettingsSection title="التواصل الاجتماعي">
                <div class="grid gap-space-md md:grid-cols-2">
                    <SettingsField
                        label="فيسبوك"
                        for="facebook-url"
                        :error="form.errors.facebook_url"
                    >
                        <SettingsIconInput
                            id="facebook-url"
                            v-model="form.facebook_url"
                            icon="link"
                            type="url"
                            :placeholder="placeholders.facebook"
                            :error="form.errors.facebook_url"
                        />
                    </SettingsField>
                    <SettingsField
                        label="إنستجرام"
                        for="instagram-url"
                        :error="form.errors.instagram_url"
                    >
                        <SettingsIconInput
                            id="instagram-url"
                            v-model="form.instagram_url"
                            icon="link"
                            type="url"
                            :placeholder="placeholders.instagram"
                            :error="form.errors.instagram_url"
                        />
                    </SettingsField>
                    <SettingsField
                        label="يوتيوب"
                        for="youtube-url"
                        :error="form.errors.youtube_url"
                    >
                        <SettingsIconInput
                            id="youtube-url"
                            v-model="form.youtube_url"
                            icon="link"
                            type="url"
                            :placeholder="placeholders.youtube"
                            :error="form.errors.youtube_url"
                        />
                    </SettingsField>
                    <SettingsField
                        label="X / تويتر"
                        for="x-url"
                        :error="form.errors.x_url"
                    >
                        <SettingsIconInput
                            id="x-url"
                            v-model="form.x_url"
                            icon="link"
                            type="url"
                            :placeholder="placeholders.x"
                            :error="form.errors.x_url"
                        />
                    </SettingsField>
                </div>
            </SettingsSection>

            <!-- Brand media -->
            <SettingsSection
                title="الهوية البصرية"
                description="الشعار وأيقونة المتصفح وصورة المشاركة على مواقع التواصل"
            >
                <div class="grid gap-space-md md:grid-cols-3">
                    <BrandMediaField
                        id="logo"
                        v-model="form.logo"
                        v-model:remove="form.remove_logo"
                        label="الشعار"
                        hint="PNG أو JPG أو WebP أو SVG، حتى 2 ميجابايت."
                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                        :mimes="[
                            'image/png',
                            'image/jpeg',
                            'image/webp',
                            'image/svg+xml',
                        ]"
                        :max-kb="2048"
                        :current="settings.media.logo"
                        :error="form.errors.logo"
                    />
                    <BrandMediaField
                        id="favicon"
                        v-model="form.favicon"
                        v-model:remove="form.remove_favicon"
                        label="أيقونة المتصفح (Favicon)"
                        hint="PNG أو ICO أو SVG مربعة، حتى 512 كيلوبايت."
                        accept="image/png,image/svg+xml,image/x-icon,image/vnd.microsoft.icon,.ico"
                        :mimes="[
                            'image/png',
                            'image/svg+xml',
                            'image/x-icon',
                            'image/vnd.microsoft.icon',
                        ]"
                        :max-kb="512"
                        :current="settings.media.favicon"
                        :error="form.errors.favicon"
                    />
                    <BrandMediaField
                        id="og-image"
                        v-model="form.og_image"
                        v-model:remove="form.remove_og_image"
                        label="صورة المشاركة (OG Image)"
                        hint="PNG أو JPG أو WebP بمقاس 1200×630، حتى 4 ميجابايت."
                        accept="image/png,image/jpeg,image/webp"
                        :mimes="['image/png', 'image/jpeg', 'image/webp']"
                        :max-kb="4096"
                        :current="settings.media.og_image"
                        :error="form.errors.og_image"
                    />
                </div>
            </SettingsSection>

            <!-- SEO (translated) -->
            <SettingsSection
                title="تحسين محركات البحث (SEO)"
                description="العنوان والوصف والكلمات المفتاحية لكل لغة"
            >
                <template #actions>
                    <LocaleTabs v-model="locale" :errors="localeErrors" />
                </template>

                <SettingsField
                    label="عنوان الصفحة (Meta Title)"
                    for="meta-title"
                    :error="form.errors[keys.metaTitle]"
                    :counter="{
                        current: form[keys.metaTitle].length,
                        max: 70,
                        recommended: 60,
                    }"
                >
                    <input
                        id="meta-title"
                        v-model="form[keys.metaTitle]"
                        type="text"
                        :dir="textDir"
                        :class="inputClass(form.errors[keys.metaTitle])"
                    />
                </SettingsField>

                <SettingsField
                    label="وصف الصفحة (Meta Description)"
                    for="meta-description"
                    :error="form.errors[keys.metaDescription]"
                    :counter="{
                        current: form[keys.metaDescription].length,
                        max: 200,
                        recommended: 160,
                    }"
                >
                    <textarea
                        id="meta-description"
                        v-model="form[keys.metaDescription]"
                        rows="3"
                        :dir="textDir"
                        :class="
                            textareaClass(form.errors[keys.metaDescription])
                        "
                    />
                </SettingsField>

                <SettingsField
                    label="الكلمات المفتاحية (Meta Keywords)"
                    for="meta-keywords"
                    hint="افصل بين الكلمات بفاصلة."
                    :error="form.errors[keys.metaKeywords]"
                >
                    <input
                        id="meta-keywords"
                        v-model="form[keys.metaKeywords]"
                        type="text"
                        :dir="textDir"
                        :class="inputClass(form.errors[keys.metaKeywords])"
                    />
                </SettingsField>

                <!-- Search result preview -->
                <div
                    class="rounded-md border-[1.5px] border-sand-tint bg-surface p-4"
                >
                    <p class="mb-2 text-body-sm font-semibold text-ink-muted">
                        معاينة نتيجة البحث
                    </p>
                    <div :dir="textDir" class="space-y-0.5">
                        <p
                            class="font-mono text-label-code-md text-ink-muted"
                            dir="ltr"
                        >
                            {{ host }}
                        </p>
                        <p
                            class="truncate text-headline-sm font-semibold text-primary"
                        >
                            {{ previewTitle }}
                        </p>
                        <p class="line-clamp-2 text-body-sm text-ink-muted">
                            {{ previewDescription }}
                        </p>
                    </div>
                </div>
            </SettingsSection>

            <!-- Analytics & robots -->
            <SettingsSection
                title="التحليلات و Robots"
                description="معرّفات التتبع وملف robots.txt"
            >
                <div class="grid gap-space-md md:grid-cols-2">
                    <SettingsField
                        label="Google Analytics ID"
                        for="ga-id"
                        :error="form.errors.google_analytics_id"
                    >
                        <input
                            id="ga-id"
                            v-model="form.google_analytics_id"
                            type="text"
                            dir="ltr"
                            placeholder="G-XXXXXXXXXX"
                            :class="inputClass(form.errors.google_analytics_id)"
                        />
                    </SettingsField>
                    <SettingsField
                        label="GTM ID"
                        for="gtm-id"
                        :error="form.errors.gtm_id"
                    >
                        <input
                            id="gtm-id"
                            v-model="form.gtm_id"
                            type="text"
                            dir="ltr"
                            placeholder="GTM-XXXXXXX"
                            :class="inputClass(form.errors.gtm_id)"
                        />
                    </SettingsField>
                    <SettingsField
                        label="Facebook Pixel"
                        for="pixel-id"
                        :error="form.errors.facebook_pixel_id"
                    >
                        <input
                            id="pixel-id"
                            v-model="form.facebook_pixel_id"
                            type="text"
                            dir="ltr"
                            inputmode="numeric"
                            placeholder="1234567890"
                            :class="inputClass(form.errors.facebook_pixel_id)"
                        />
                    </SettingsField>
                    <SettingsField
                        label="Search Console Verification"
                        for="search-console"
                        hint="الرمز فقط، بدون وسم meta."
                        :error="form.errors.search_console_verification"
                    >
                        <input
                            id="search-console"
                            v-model="form.search_console_verification"
                            type="text"
                            dir="ltr"
                            :class="
                                inputClass(
                                    form.errors.search_console_verification,
                                )
                            "
                        />
                    </SettingsField>
                </div>

                <SettingsField
                    label="robots.txt"
                    for="robots-txt"
                    :error="form.errors.robots_txt"
                >
                    <textarea
                        id="robots-txt"
                        v-model="form.robots_txt"
                        rows="6"
                        dir="ltr"
                        spellcheck="false"
                        :class="[
                            textareaClass(form.errors.robots_txt),
                            'font-mono',
                        ]"
                    />
                </SettingsField>
            </SettingsSection>

            <!-- Save bar -->
            <div
                class="sticky bottom-4 z-10 flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest/95 px-5 py-3 shadow-card-hover backdrop-blur-sm"
            >
                <p
                    class="flex items-center gap-1.5 text-body-sm"
                    :class="
                        form.isDirty ? 'text-survey-orange' : 'text-ink-muted'
                    "
                >
                    <span class="material-symbols-outlined text-[18px]">{{
                        form.isDirty ? 'edit_note' : 'check_circle'
                    }}</span>
                    {{
                        form.isDirty
                            ? 'لديك تغييرات غير محفوظة'
                            : 'كل التغييرات محفوظة'
                    }}
                </p>
                <button
                    type="submit"
                    :disabled="form.processing || !form.isDirty"
                    class="flex h-11 shrink-0 items-center gap-2 rounded-md bg-survey-orange px-6 text-body-sm font-semibold text-white shadow-xs transition-all hover:bg-survey-orange-hover active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span class="material-symbols-outlined text-[20px]">{{
                        form.processing ? 'progress_activity' : 'save'
                    }}</span>
                    {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ الإعدادات' }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>
