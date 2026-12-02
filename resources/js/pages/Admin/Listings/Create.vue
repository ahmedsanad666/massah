<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import ListingForm from '@/Components/Admin/Listings/ListingForm.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { ListingOptions } from '@/types';

// MODULE: Listings | Presentation (Vue page). WHY: Thin page: layout, header and the shared form.
defineProps<{
    options: ListingOptions;
}>();

function handleLogout(): void {
    router.post('/admin/logout');
}
</script>

<template>
    <AdminLayout
        title="إضافة إعلان"
        active-nav="listings"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'الإعلانات والمعدات', href: '/admin/listings' },
            { label: 'إضافة إعلان' },
        ]"
        @logout="handleLogout"
    >
        <div
            class="flex flex-col justify-between gap-space-md sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span
                        class="text-[22px] leading-none font-bold text-survey-orange"
                        >◆</span
                    >
                    <h1
                        class="text-headline-md leading-tight font-semibold tracking-tight text-ink"
                    >
                        إضافة إعلان
                    </h1>
                </div>
                <p class="text-body-sm text-ink-muted">
                    أنشئ عرضاً أو طلباً جديداً باسم أحد الحسابات المسجلة.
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

        <ListingForm mode="create" :options="options" />
    </AdminLayout>
</template>
