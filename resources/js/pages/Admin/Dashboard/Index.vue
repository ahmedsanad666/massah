<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const page = usePage();
const admin = computed(() => page.props.auth.admin);

function handleLogout(): void {
    router.post('/admin/logout');
}
</script>

<template>
    <AdminLayout
        title="لوحة التحكم"
        active-nav="dashboard"
        :breadcrumbs="[
            { label: 'الرئيسية', href: '/admin' },
            { label: 'لوحة التحكم والمراقبة' },
        ]"
        @logout="handleLogout"
    >
        <!-- Welcome Header -->
        <div
            class="flex flex-col justify-between gap-space-md pt-2 pb-1 md:flex-row md:items-center"
        >
            <div class="space-y-1">
                <h1
                    class="text-headline-md leading-tight font-semibold text-ink"
                >
                    مرحباً، {{ admin?.name ?? 'مشرف النظام' }}
                </h1>
                <p class="text-body-md text-ink-muted">
                    أنت الآن متصل بلوحة إدارة مساحة عبر جلسة المشرفين المحمية.
                </p>
            </div>

            <div
                class="inline-flex w-fit items-center gap-2.5 rounded-full border-[1.5px] border-sand-tint bg-surface-container-low px-4 py-1.5 shadow-xs"
            >
                <span class="relative flex h-2 w-2">
                    <span
                        class="absolute inline-flex h-full w-full animate-ping rounded-full bg-verified-green opacity-75"
                    />
                    <span
                        class="relative inline-flex h-2 w-2 rounded-full bg-verified-green"
                    />
                </span>
                <span
                    class="font-mono text-label-code-sm font-semibold text-ink"
                    dir="ltr"
                >
                    ADMIN_GUARD: ACTIVE
                </span>
            </div>
        </div>

        <!-- Phase 3 Stats Placeholder Card -->
        <section
            class="rounded-md border-2 border-sand-tint bg-surface-container-lowest p-space-lg"
        >
            <div class="flex items-center gap-2">
                <span class="text-headline-sm font-bold text-survey-orange"
                    >◆</span
                >
                <h2 class="text-headline-sm font-semibold text-ink">
                    إحصائيات المنصة
                </h2>
            </div>
            <p class="mt-2 text-body-md text-ink-muted">
                سيتم ربط بطاقات الإحصائيات وآخر الإعلانات المضافة في المرحلة
                الثالثة عبر
                <code class="font-mono text-label-code-md" dir="ltr"
                    >DashboardStatsService</code
                >.
            </p>
        </section>
    </AdminLayout>
</template>
