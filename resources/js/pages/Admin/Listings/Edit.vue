<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ListingForm from '@/Components/Admin/Listings/ListingForm.vue';
import ListingPhotoManager from '@/Components/Admin/Listings/ListingPhotoManager.vue';
import ListingStatusDialog from '@/Components/Admin/Listings/ListingStatusDialog.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { ListingItem, ListingOptions } from '@/types';

// MODULE: Listings | Presentation (Vue page). WHY: Thin page: layout, header, the shared form and the photo manager.
const props = defineProps<{
    listing: ListingItem;
    options: ListingOptions;
}>();

const statusOpen = ref(false);
const photos = computed(() => props.listing.photos);
const publicId = computed(() => props.listing.public_id);

function handleLogout(): void {
    router.post('/admin/logout');
}
</script>

<template>
    <AdminLayout
        title="تعديل الإعلان"
        active-nav="listings"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الإعلانات والمعدات', href: '/admin/listings' },
            { label: 'تعديل الإعلان' },
        ]"
        @logout="handleLogout"
    >
        <div
            class="flex flex-col justify-between gap-space-md sm:flex-row sm:items-center"
        >
            <div class="min-w-0 space-y-1">
                <div class="flex items-center gap-2">
                    <span
                        class="text-[22px] leading-none font-bold text-survey-orange"
                        >◆</span
                    >
                    <h1
                        class="truncate text-headline-md leading-tight font-semibold tracking-tight text-ink"
                    >
                        تعديل الإعلان
                    </h1>
                </div>
                <p
                    class="flex flex-wrap items-center gap-2 text-body-sm text-ink-muted"
                >
                    <span class="truncate">{{ listing.title }}</span>
                    <span
                        class="rounded-sm border border-sand-tint bg-surface-container-low px-2 py-0.5 font-mono text-label-code-md text-ink-muted"
                        dir="ltr"
                        >{{ listing.public_id }}</span
                    >
                </p>
            </div>

            <Link
                href="/admin/listings"
                class="flex h-11 shrink-0 items-center gap-2 rounded-md border-[1.5px] border-sand-tint px-5 text-body-sm font-semibold text-ink transition-colors hover:bg-surface-container"
            >
                <span class="material-symbols-outlined text-[20px]"
                    >arrow_forward</span
                >
                <span>العودة للإعلانات</span>
            </Link>
        </div>

        <!-- WHY: The key rebuilds the form when another listing is opened, so no old values linger. -->
        <ListingForm
            :key="listing.public_id"
            mode="edit"
            :options="options"
            :listing="listing"
            @status="statusOpen = true"
        >
            <template #photos>
                <ListingPhotoManager :public-id="publicId" :photos="photos" />
            </template>
        </ListingForm>

        <ListingStatusDialog
            :open="statusOpen"
            :listing="listing"
            @close="statusOpen = false"
        />
    </AdminLayout>
</template>
