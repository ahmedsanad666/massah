<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { HomeOrganization } from '@/types';

defineProps<{
    organizations: HomeOrganization[];
}>();
</script>

<template>
    <section
        class="bg-surface-container-low px-margin-mobile py-14 md:px-6 lg:px-margin"
    >
        <div class="mx-auto max-w-canvas">
            <div class="mb-8 border-b-2 border-dashed border-sand-tint pb-3">
                <div class="flex items-center gap-3">
                    <span class="text-headline-sm text-primary">◆</span>
                    <h2 class="text-headline-md font-bold text-ink">
                        شركات ومكاتب مميزة
                    </h2>
                </div>
                <p
                    class="mt-1 font-mono text-label-code-md font-bold text-survey-orange"
                    dir="ltr"
                >
                    VERIFIED_HARDWARE_INDEX
                </p>
                <p class="mt-1 text-body-sm text-ink-muted">
                    مكاتب وشركات وتوكيلات معتمدة على منصة مسّاح
                </p>
            </div>

            <p
                v-if="organizations.length === 0"
                class="rounded-md border-2 border-dashed border-sand-tint bg-surface-container-lowest px-4 py-8 text-center text-body-md text-ink-muted"
            >
                ستتوفر قريباً
            </p>

            <div
                v-else
                class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4"
            >
                <Link
                    v-for="office in organizations"
                    :key="office.public_id"
                    :href="`/profiles/${office.slug}`"
                    class="flex flex-col justify-between rounded-md border-[1.5px] border-outline-variant bg-surface-container-lowest p-6 transition-shadow hover:shadow-card-hover"
                >
                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <span
                                class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-md bg-secondary font-mono text-label-code-md font-bold text-on-secondary"
                                dir="ltr"
                            >
                                <img
                                    v-if="office.logo_url"
                                    :src="office.logo_url"
                                    :alt="office.name"
                                    class="h-full w-full object-cover"
                                />
                                <template v-else>{{ office.code }}</template>
                            </span>
                            <span
                                class="rounded bg-secondary-container px-2 py-0.5 text-body-sm text-on-secondary-container"
                            >
                                {{ office.type_name }}
                            </span>
                        </div>
                        <h3 class="text-body-md font-bold text-on-surface">
                            {{ office.name }}
                        </h3>
                        <p
                            v-if="office.about"
                            class="mt-3 line-clamp-2 text-body-sm text-on-surface-variant"
                        >
                            {{ office.about }}
                        </p>
                    </div>
                    <div
                        class="mt-4 flex items-center justify-between border-t border-sand-tint pt-3 text-body-sm"
                    >
                        <span class="font-bold text-tertiary">معتمد</span>
                        <span class="text-on-surface-variant">{{
                            office.governorate_name
                        }}</span>
                    </div>
                </Link>
            </div>

            <div class="mt-8">
                <Link
                    href="/companies"
                    class="text-body-sm font-bold text-survey-orange hover:underline"
                >
                    عرض جميع الشركات والمكاتب
                </Link>
            </div>
        </div>
    </section>
</template>
