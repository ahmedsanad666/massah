<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Footer from '@/Components/Public/Footer.vue';
import Navbar from '@/Components/Public/Navbar.vue';
import type { PublicNavItem } from '@/types';

const props = withDefaults(
    defineProps<{
        title?: string;
        activeNav?: string;
        navItems?: PublicNavItem[];
        search?: string;
        postAdHref?: string;
        loginHref?: string;
        profileHref?: string;
    }>(),
    {
        title: undefined,
        activeNav: 'marketplace',
        navItems: undefined,
        search: '',
        postAdHref: '#',
        loginHref: '/login',
        profileHref: '#',
    },
);

const emit = defineEmits<{
    'update:search': [value: string];
    searchSubmit: [value: string];
}>();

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
        class="flex min-h-screen flex-col bg-sand font-sans text-ink antialiased"
    >
        <Navbar
            :active-key="activeNav"
            :nav-items="navItems"
            :search="search"
            :post-ad-href="postAdHref"
            :login-href="loginHref"
            :profile-href="profileHref"
            @update:search="emit('update:search', $event)"
            @search-submit="emit('searchSubmit', $event)"
        />

        <main class="min-h-[calc(100vh-5rem)] w-full flex-1 bg-sand pt-20">
            <div
                v-if="flashSuccess || flashError"
                class="mx-auto max-w-canvas space-y-space-sm px-margin-mobile pt-space-md md:px-6 lg:px-margin"
            >
                <div
                    v-if="flashSuccess"
                    role="status"
                    class="flex items-center justify-between gap-space-md rounded-md border-[1.5px] border-verified-green/30 bg-surface-container-lowest px-space-md py-3 text-body-sm font-medium text-on-tertiary-container"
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
                        class="text-ink-muted hover:text-ink"
                        aria-label="إغلاق التنبيه"
                        @click="dismissFlash(flashSuccess)"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >close</span
                        >
                    </button>
                </div>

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
            </div>

            <slot />
        </main>

        <Footer />
    </div>
</template>
