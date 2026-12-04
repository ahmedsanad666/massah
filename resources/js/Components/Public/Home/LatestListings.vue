<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ListingCard from '@/Components/Public/ListingCard.vue';
import SectionHeader from '@/Components/Shared/SectionHeader.vue';
import type { ListingSummary } from '@/types';

defineProps<{
    listings: ListingSummary[];
}>();
</script>

<template>
    <section
        class="border-y border-sand-tint bg-sand/40 px-margin-mobile py-10 md:px-6 lg:px-margin"
    >
        <div class="mx-auto max-w-canvas">
            <div
                class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <SectionHeader size="lg">
                    أحدث إعلانات الأجهزة والمعدات المساحية
                </SectionHeader>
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
                <ListingCard
                    v-for="listing in listings"
                    :key="listing.public_id"
                    :listing="listing"
                />
            </div>
        </div>
    </section>
</template>
