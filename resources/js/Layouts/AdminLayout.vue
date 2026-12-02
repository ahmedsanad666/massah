<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminHeader from '@/Components/Admin/AdminHeader.vue';
import AdminSidebar from '@/Components/Admin/AdminSidebar.vue';
import { useSidebarCollapsed } from '@/Composables/useSidebarCollapsed';
import type { AdminNavGroup, BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        title?: string;
        activeNav?: string;
        breadcrumbs?: BreadcrumbItem[];
        navGroups?: AdminNavGroup[];
        listingsCount?: number;
        accountsCount?: number;
        search?: string;
        searchPlaceholder?: string;
        hasUnreadNotifications?: boolean;
    }>(),
    {
        title: undefined,
        activeNav: 'dashboard',
        breadcrumbs: undefined,
        navGroups: undefined,
        listingsCount: undefined,
        accountsCount: undefined,
        search: '',
        searchPlaceholder: undefined,
        hasUnreadNotifications: false,
    },
);

const emit = defineEmits<{
    logout: [];
    'update:search': [value: string];
    searchSubmit: [value: string];
}>();

const sidebarOpen = ref(false);
const { collapsed } = useSidebarCollapsed();
const dismissedFlash = ref<string | null>(null);

const page = usePage();
const flashSuccess = computed(() => {
    const message = page.props.flash?.success ?? null;
    return message && message !== dismissedFlash.value ? message : null;
});
const flashError = computed(() => {
    const message = page.props.flash?.error ?? null;
    return message && message !== dismissedFlash.value ? message : null;
});

function dismissFlash(message: string): void {
    dismissedFlash.value = message;
}
</script>

<template>
    <Head v-if="props.title" :title="props.title" />

    <div
        class="relative min-h-screen bg-surface font-sans text-on-surface antialiased"
    >
        <AdminSidebar
            :open="sidebarOpen"
            :active-key="activeNav"
            :groups="navGroups"
            :listings-count="listingsCount"
            :accounts-count="accountsCount"
            @close="sidebarOpen = false"
            @logout="emit('logout')"
        />

        <div
            class="flex min-h-screen flex-col bg-surface transition-[margin] duration-200"
            :class="collapsed ? 'lg:ms-[72px]' : 'lg:ms-[260px]'"
        >
            <AdminHeader
                :collapsed="collapsed"
                :breadcrumbs="breadcrumbs"
                :search="search"
                :search-placeholder="searchPlaceholder"
                :has-unread-notifications="hasUnreadNotifications"
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
                @update:search="emit('update:search', $event)"
                @search-submit="emit('searchSubmit', $event)"
            >
                <template #actions>
                    <slot name="header-actions" />
                </template>
            </AdminHeader>

            <main
                class="relative mx-auto min-h-[calc(100vh-56px)] w-full max-w-[1440px] bg-surface px-space-md pt-14 pb-space-lg lg:px-space-lg"
            >
                <div class="flex w-full flex-col gap-space-lg pt-space-lg">
                    <!-- Flash Success Banner -->
                    <div
                        v-if="flashSuccess"
                        role="status"
                        class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-verified-green/30 bg-tertiary-fixed/40 px-space-md py-3 text-body-sm font-medium text-on-tertiary-container"
                    >
                        <div class="flex items-center gap-space-xs">
                            <span
                                class="material-symbols-outlined text-[20px] text-verified-green"
                                >check_circle</span
                            >
                            <span>{{ flashSuccess }}</span>
                        </div>
                        <button
                            type="button"
                            class="text-on-tertiary-container/70 hover:text-on-tertiary-container"
                            aria-label="إغلاق التنبيه"
                            @click="dismissFlash(flashSuccess)"
                        >
                            <span class="material-symbols-outlined text-[18px]"
                                >close</span
                            >
                        </button>
                    </div>

                    <!-- Flash Error Banner -->
                    <div
                        v-if="flashError"
                        role="alert"
                        class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-error/30 bg-error-container px-space-md py-3 text-body-sm font-medium text-on-error-container"
                    >
                        <div class="flex items-center gap-space-xs">
                            <span
                                class="material-symbols-outlined text-[20px] text-error"
                                >error</span
                            >
                            <span>{{ flashError }}</span>
                        </div>
                        <button
                            type="button"
                            class="text-on-error-container/70 hover:text-on-error-container"
                            aria-label="إغلاق التنبيه"
                            @click="dismissFlash(flashError)"
                        >
                            <span class="material-symbols-outlined text-[18px]"
                                >close</span
                            >
                        </button>
                    </div>

                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
