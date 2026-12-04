<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { PublicNavItem } from '@/types';

// Pages for these paths are not built yet. One list, so the href changes in one place later.
const NAV_ITEMS: PublicNavItem[] = [
    { key: 'home', label: 'الرئيسية', href: '/' },
    { key: 'marketplace', label: 'سوق المعدات', href: '/equipment' },
    { key: 'verified-dealers', label: 'الشركات المعتمدة', href: '/companies' },
    {
        key: 'calibration',
        label: 'مراكز المعايرة',
        href: '/calibration-centers',
    },
    { key: 'field-guide', label: 'دليل المستخدم', href: '/guide' },
];

const LISTING_CREATE_HREF = '/equipment/create';
const LOGIN_HREF = '/login';
const FALLBACK_SITE_NAME = 'مَسّاح';

withDefaults(
    defineProps<{
        profileHref?: string;
    }>(),
    {
        profileHref: '#',
    },
);

const mobileMenuOpen = ref(false);
const page = usePage();
const user = computed(() => page.props.auth.user);
// Admins have their own login, so one can be signed in here while `user` is empty.
const isAdmin = computed(() => page.props.auth.admin !== null);
const siteName = computed(
    () => page.props.site.name_ar?.trim() || FALLBACK_SITE_NAME,
);
const slogan = computed(() => page.props.site.slogan_ar?.trim() ?? '');
const logoUrl = computed(() => page.props.site.logo_url);
const postAdHref = computed(() =>
    user.value ? LISTING_CREATE_HREF : LOGIN_HREF,
);

const currentPath = computed(() => page.url.split('?')[0] ?? '/');

function isItemActive(item: PublicNavItem): boolean {
    if (item.href === '/') {
        return currentPath.value === '/';
    }

    return (
        currentPath.value === item.href ||
        currentPath.value.startsWith(`${item.href}/`)
    );
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header
        class="fixed top-0 z-50 w-full border-b border-sand-tint bg-sand/90 shadow-[0_1px_8px_rgba(20,33,61,0.06)] backdrop-blur-md"
    >
        <div
            class="mx-auto flex h-20 max-w-canvas items-center justify-between gap-space-md px-margin-mobile md:px-6 lg:px-margin"
        >
            <!-- Brand + Primary Navigation -->
            <div class="flex min-w-0 items-center gap-8">
                <Link href="/" class="group flex min-w-0 items-center gap-3">
                    <img
                        v-if="logoUrl"
                        :src="logoUrl"
                        :alt="siteName"
                        class="h-9 w-auto max-w-16 object-contain"
                    />
                    <div
                        v-else
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded bg-survey-orange font-mono text-lg font-bold text-on-primary shadow-xs transition-colors group-hover:bg-survey-orange-hover"
                    >
                        <span class="material-symbols-outlined text-[22px]"
                            >polyline</span
                        >
                    </div>
                    <div class="flex min-w-0 flex-col">
                        <span
                            class="truncate text-headline-md leading-none font-bold tracking-tight text-ink"
                        >
                            {{ siteName }}
                        </span>
                        <span
                            v-if="slogan"
                            class="mt-0.5 truncate text-body-sm text-ink-muted"
                        >
                            {{ slogan }}
                        </span>
                    </div>
                </Link>

                <nav class="hidden items-center gap-7 xl:flex">
                    <Link
                        v-for="item in NAV_ITEMS"
                        :key="item.key"
                        :href="item.href"
                        :aria-current="isItemActive(item) ? 'page' : undefined"
                        class="text-body-sm whitespace-nowrap transition-colors"
                        :class="
                            isItemActive(item)
                                ? 'border-b-2 border-survey-orange pb-1 font-bold text-survey-orange'
                                : 'text-ink-muted hover:text-ink'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>

            <!-- CTA + Auth Controls -->
            <div class="flex shrink-0 items-center justify-end gap-3 md:gap-4">
                <Link
                    v-if="isAdmin"
                    href="/admin"
                    class="hidden h-11 shrink-0 items-center rounded border-[1.5px] border-ink px-4 text-body-sm font-bold text-ink transition-colors hover:bg-ink hover:text-sand lg:inline-flex"
                >
                    لوحة الإدارة
                </Link>
                <Link
                    :href="postAdHref"
                    class="inline-flex h-11 shrink-0 items-center gap-2 rounded bg-survey-orange px-4 text-body-sm font-bold text-on-primary shadow-xs transition-colors hover:bg-survey-orange-hover"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >add_circle</span
                    >
                    <span class="hidden sm:inline">أضف إعلانك</span>
                </Link>

                <template v-if="user">
                    <Link
                        :href="profileHref"
                        class="inline-flex items-center gap-2 rounded border-[1.5px] border-sand-tint bg-surface-container-lowest px-2.5 py-1.5 text-body-sm font-medium text-ink transition-colors hover:border-survey-orange"
                    >
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-survey-orange text-on-primary"
                        >
                            <span class="material-symbols-outlined text-[16px]"
                                >person</span
                            >
                        </span>
                        <span
                            class="hidden max-w-[140px] truncate sm:inline"
                            dir="ltr"
                        >
                            {{ user.email }}
                        </span>
                    </Link>
                    <button
                        type="button"
                        class="hidden shrink-0 px-2 py-1 text-body-sm font-semibold text-ink-muted transition-colors hover:text-ink sm:inline-block"
                        @click="logout"
                    >
                        خروج
                    </button>
                </template>

                <Link
                    v-else
                    :href="LOGIN_HREF"
                    class="hidden shrink-0 px-2 py-1 text-body-sm font-semibold text-ink-muted transition-colors hover:text-ink sm:inline-block"
                >
                    تسجيل الدخول
                </Link>

                <!-- Mobile Menu Toggle -->
                <button
                    type="button"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded border-[1.5px] border-sand-tint bg-surface-container-lowest text-ink transition-colors hover:bg-surface-container-high xl:hidden"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="القائمة الرئيسية"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <span class="material-symbols-outlined text-[22px]">
                        {{ mobileMenuOpen ? 'close' : 'menu' }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Mobile Slide-Down Drawer -->
        <div
            v-if="mobileMenuOpen"
            class="border-t border-sand-tint bg-sand px-margin-mobile py-space-md shadow-card-hover xl:hidden"
        >
            <nav class="flex flex-col gap-1">
                <Link
                    v-for="item in NAV_ITEMS"
                    :key="item.key"
                    :href="item.href"
                    :aria-current="isItemActive(item) ? 'page' : undefined"
                    class="rounded px-3 py-2.5 text-body-md transition-colors"
                    :class="
                        isItemActive(item)
                            ? 'bg-survey-orange-soft font-bold text-survey-orange'
                            : 'text-ink hover:bg-sand-tint'
                    "
                    @click="mobileMenuOpen = false"
                >
                    {{ item.label }}
                </Link>

                <Link
                    v-if="isAdmin"
                    href="/admin"
                    class="mt-2 rounded border-[1.5px] border-ink px-3 py-2.5 text-center text-body-sm font-bold text-ink lg:hidden"
                >
                    لوحة الإدارة
                </Link>
                <Link
                    v-if="!user"
                    :href="LOGIN_HREF"
                    class="mt-2 rounded border-[1.5px] border-sand-tint bg-surface-container-lowest px-3 py-2.5 text-center text-body-sm font-semibold text-ink sm:hidden"
                    @click="mobileMenuOpen = false"
                >
                    تسجيل الدخول
                </Link>
                <button
                    v-else
                    type="button"
                    class="mt-2 rounded border-[1.5px] border-sand-tint bg-surface-container-lowest px-3 py-2.5 text-center text-body-sm font-semibold text-ink sm:hidden"
                    @click="logout"
                >
                    خروج
                </button>
            </nav>
        </div>
    </header>
</template>
