<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { PublicNavItem } from '@/types';

const props = withDefaults(
    defineProps<{
        activeKey?: string;
        navItems?: PublicNavItem[];
        search?: string;
        postAdHref?: string;
        loginHref?: string;
        profileHref?: string;
    }>(),
    {
        activeKey: 'marketplace',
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

const mobileMenuOpen = ref(false);
const page = usePage();
const user = computed(() => page.props.auth.user);

const defaultNavItems: PublicNavItem[] = [
    { key: 'marketplace', label: 'سوق المعدات', href: '/' },
    { key: 'categories', label: 'التصنيفات', href: '#' },
    { key: 'verified-dealers', label: 'الشركات المعتمدة', href: '#' },
    { key: 'field-guide', label: 'دليل الاستخدام', href: '#' },
];

const items = computed(() => props.navItems ?? defaultNavItems);

function isItemActive(item: PublicNavItem): boolean {
    if (typeof item.active === 'boolean') {
        return item.active;
    }

    return item.key === props.activeKey;
}

function onSearchInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    emit('update:search', target.value);
}

function onSearchSubmit(): void {
    emit('searchSubmit', props.search);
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
            <div class="flex items-center gap-8">
                <Link href="/" class="group flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded bg-survey-orange font-mono text-lg font-bold text-on-primary shadow-xs transition-colors group-hover:bg-survey-orange-hover"
                    >
                        <span class="material-symbols-outlined text-[22px]"
                            >polyline</span
                        >
                    </div>
                    <div class="flex flex-col">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="text-headline-md leading-none font-bold tracking-tight text-ink"
                                >مَسّاح</span
                            >
                            <span
                                class="inline-block h-1.5 w-1.5 rounded-full bg-survey-orange"
                            />
                        </div>
                        <span
                            class="mt-0.5 font-mono text-label-code-md tracking-wider text-ink-muted uppercase"
                            dir="ltr"
                        >
                            EGY-SURVEY-EQUIP
                        </span>
                    </div>
                </Link>

                <nav class="hidden items-center gap-7 xl:flex">
                    <Link
                        v-for="item in items"
                        :key="item.key"
                        :href="item.href"
                        :aria-current="isItemActive(item) ? 'page' : undefined"
                        class="text-body-sm transition-colors"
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

            <!-- Search + CTA + Auth Controls -->
            <div
                class="flex flex-1 items-center justify-end gap-3 md:max-w-lg md:gap-4"
            >
                <form
                    class="relative hidden w-full max-w-xs md:block"
                    @submit.prevent="onSearchSubmit"
                >
                    <input
                        :value="search"
                        type="text"
                        placeholder="بحث عن طراز، محطة رصد، GPS..."
                        class="w-full rounded border-[1.5px] border-sand-tint bg-sand-tint/60 py-2 ps-9 pe-3 font-sans text-body-sm text-ink placeholder-ink-muted/70 transition-colors focus:border-survey-orange focus:ring-1 focus:ring-survey-orange focus:outline-none"
                        @input="onSearchInput"
                    />
                    <span
                        class="material-symbols-outlined pointer-events-none absolute start-2.5 top-2.5 text-[18px] text-ink-muted"
                    >
                        search
                    </span>
                </form>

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

                <template v-else>
                    <Link
                        :href="loginHref"
                        class="hidden shrink-0 px-2 py-1 text-body-sm font-semibold text-ink-muted transition-colors hover:text-ink sm:inline-block"
                    >
                        تسجيل الدخول
                    </Link>
                    <Link
                        :href="loginHref"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-survey-orange text-on-primary transition-colors hover:bg-survey-orange-hover"
                        aria-label="تسجيل الدخول"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >person</span
                        >
                    </Link>
                </template>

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
            <form
                class="relative mb-space-md md:hidden"
                @submit.prevent="onSearchSubmit"
            >
                <input
                    :value="search"
                    type="text"
                    placeholder="بحث عن طراز، محطة رصد، GPS..."
                    class="w-full rounded border-[1.5px] border-sand-tint bg-surface-container-lowest py-2.5 ps-9 pe-3 font-sans text-body-sm text-ink placeholder-ink-muted/70 focus:border-survey-orange focus:ring-1 focus:ring-survey-orange focus:outline-none"
                    @input="onSearchInput"
                />
                <span
                    class="material-symbols-outlined pointer-events-none absolute start-2.5 top-2.5 text-[18px] text-ink-muted"
                >
                    search
                </span>
            </form>

            <nav class="flex flex-col gap-1">
                <Link
                    v-for="item in items"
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
                    v-if="!user"
                    :href="loginHref"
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
