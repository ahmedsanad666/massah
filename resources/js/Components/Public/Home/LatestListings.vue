<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { HomeListingSummary } from '@/types';

defineProps<{
    listings: HomeListingSummary[];
}>();

const conditions: Record<HomeListingSummary['condition'] & string, string> = {
    new: 'جديد',
    used: 'مستعمل',
    refurbished: 'مجدّد',
};

function badge(listing: HomeListingSummary): string {
    if (listing.direction === 'request') {
        return 'طلب';
    }

    return listing.deal_type === 'rent' ? 'عرض إيجار' : 'عرض بيع';
}

function conditionLabel(listing: HomeListingSummary): string {
    if (listing.condition === null) {
        return 'غير محددة';
    }

    return conditions[listing.condition];
}

function whatsappHref(number: string): string {
    const digits = number.replace(/\D/g, '');

    return digits === '' ? '#' : `https://wa.me/${digits}`;
}
</script>

<template>
    <section
        class="border-y border-sand-tint bg-sand/40 px-margin-mobile py-10 md:px-6 lg:px-margin"
    >
        <div class="mx-auto max-w-canvas">
            <div
                class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <div
                        class="flex items-center gap-2 font-mono text-label-code-md font-bold text-survey-orange"
                        dir="ltr"
                    >
                        <span class="inline-block h-1 w-2.5 bg-survey-orange" />
                        LATEST_LISTINGS
                    </div>
                    <h2
                        class="mt-1 text-headline-md font-bold text-ink md:text-headline-lg"
                    >
                        أحدث إعلانات الأجهزة والمعدات المساحية
                    </h2>
                </div>
                <Link
                    href="/equipment"
                    class="text-body-sm font-bold text-survey-orange hover:underline"
                >
                    عرض جميع الإعلانات
                </Link>
            </div>

            <p
                v-if="listings.length === 0"
                class="rounded-md border-2 border-dashed border-sand-tint bg-surface-container-lowest px-4 py-8 text-center text-body-md text-ink-muted"
            >
                لا توجد إعلانات نشطة حالياً.
            </p>

            <div
                v-else
                class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
            >
                <article
                    v-for="listing in listings"
                    :key="listing.public_id"
                    class="flex flex-col justify-between overflow-hidden rounded-md border-2 border-sand-tint bg-surface-container-lowest"
                >
                    <div>
                        <Link
                            :href="`/${listing.slug}-${listing.public_id}`"
                            class="relative flex h-40 items-center justify-center bg-sand-tint"
                        >
                            <img
                                v-if="listing.photo_url"
                                :src="listing.photo_url"
                                :alt="listing.title"
                                class="h-full w-full object-cover"
                            />
                            <span
                                v-else
                                class="material-symbols-outlined text-[64px] text-ink/30"
                                >image</span
                            >
                            <span
                                class="absolute start-3 top-3 inline-flex items-center rounded bg-survey-orange px-2.5 py-1 font-mono text-label-code-md font-bold text-on-primary"
                            >
                                {{ badge(listing) }}
                            </span>
                            <span
                                v-if="listing.brand"
                                class="absolute end-2 bottom-2 rounded bg-surface-container-lowest/90 px-2 py-0.5 font-mono text-label-code-md font-bold text-ink"
                                dir="ltr"
                            >
                                {{ listing.brand.name }}
                            </span>
                        </Link>
                        <div class="p-5">
                            <div
                                class="mb-1.5 flex items-center justify-between font-mono text-label-code-md text-ink-muted"
                            >
                                <span>{{ listing.category.name_ar }}</span>
                                <span
                                    v-if="listing.has_calibration_certificate"
                                    class="font-bold text-verified-green"
                                    >معايرة سارية</span
                                >
                            </div>
                            <h3 class="text-body-md font-bold text-ink">
                                <Link
                                    :href="`/${listing.slug}-${listing.public_id}`"
                                    class="hover:text-survey-orange"
                                >
                                    {{ listing.title }}
                                </Link>
                            </h3>
                            <dl
                                class="mt-3 space-y-1.5 text-body-sm text-ink-muted"
                            >
                                <div
                                    class="flex items-center justify-between gap-3 border-b border-dashed border-sand-tint py-1"
                                >
                                    <dt>الحالة الفنية</dt>
                                    <dd class="text-end font-semibold text-ink">
                                        {{ conditionLabel(listing) }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-3 py-1"
                                >
                                    <dt>الموقع</dt>
                                    <dd class="font-semibold text-ink">
                                        {{ listing.governorate.name_ar }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 border-t border-sand-tint bg-sand/30 p-4"
                    >
                        <div>
                            <div
                                class="font-mono text-label-code-sm text-ink-muted"
                            >
                                نظام السعر
                            </div>
                            <div class="text-body-sm font-bold text-ink">
                                السعر عند التواصل
                            </div>
                        </div>
                        <a
                            :href="whatsappHref(listing.whatsapp_number)"
                            class="inline-flex items-center gap-1.5 rounded-md bg-whatsapp-green px-3.5 py-2 text-body-sm font-bold text-on-primary"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <span class="material-symbols-outlined text-[16px]"
                                >chat</span
                            >
                            واتساب
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
