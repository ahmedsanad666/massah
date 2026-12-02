<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        search?: string;
        searchPlaceholder?: string;
        hasUnreadNotifications?: boolean;
        collapsed?: boolean;
    }>(),
    {
        collapsed: false,
        breadcrumbs: () => [
            { label: 'الرئيسية', href: '#' },
            { label: 'لوحة التحكم والمراقبة' },
        ],
        search: '',
        searchPlaceholder: 'بحث في المعدات، الأعضاء، السجلات...',
        hasUnreadNotifications: false,
    },
);

const emit = defineEmits<{
    toggleSidebar: [];
    'update:search': [value: string];
    searchSubmit: [value: string];
}>();

function onSearchInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    emit('update:search', target.value);
}

function onSearchSubmit(): void {
    emit('searchSubmit', props.search);
}
</script>

<template>
    <header
        class="fixed start-0 end-0 top-0 z-40 flex h-14 items-center justify-between gap-space-md border-b-[1.5px] border-sand-tint bg-surface-container-lowest px-space-md shadow-[0_1px_4px_rgba(0,0,0,0.03)] transition-[inset-inline-start] duration-200 lg:px-space-lg"
        :class="collapsed ? 'lg:start-[72px]' : 'lg:start-[260px]'"
    >
        <!-- Mobile Sidebar Trigger + Breadcrumbs -->
        <div class="flex min-w-0 items-center gap-space-sm">
            <button
                type="button"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded border-[1.5px] border-sand-tint bg-surface-container-lowest text-secondary transition-colors hover:bg-surface-container hover:text-on-surface lg:hidden"
                aria-label="فتح القائمة الجانبية"
                @click="emit('toggleSidebar')"
            >
                <span class="material-symbols-outlined text-[20px]">menu</span>
            </button>

            <nav
                aria-label="مسار التنقل"
                class="flex min-w-0 items-center gap-space-xs text-body-sm text-secondary"
            >
                <template
                    v-for="(crumb, index) in breadcrumbs"
                    :key="`${crumb.label}-${index}`"
                >
                    <span
                        v-if="index > 0"
                        class="material-symbols-outlined text-[16px] text-outline-variant ltr:rotate-180"
                    >
                        chevron_left
                    </span>

                    <Link
                        v-if="crumb.href && index < breadcrumbs.length - 1"
                        :href="crumb.href"
                        class="truncate font-semibold text-on-surface-variant transition-colors hover:text-on-surface"
                    >
                        {{ crumb.label }}
                    </Link>

                    <span
                        v-else
                        class="truncate"
                        :class="
                            index === breadcrumbs.length - 1
                                ? 'font-bold text-primary'
                                : 'font-semibold text-on-surface-variant'
                        "
                    >
                        {{ crumb.label }}
                    </span>
                </template>
            </nav>
        </div>

        <!-- Global Search + Utility Controls -->
        <div class="flex shrink-0 items-center gap-space-sm md:gap-space-md">
            <form
                class="relative hidden w-[260px] md:block lg:w-[320px]"
                @submit.prevent="onSearchSubmit"
            >
                <input
                    :value="search"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="h-9 w-full rounded border-[1.5px] border-sand-tint bg-surface-container-low ps-9 pe-space-sm text-body-sm text-on-surface transition-colors placeholder:text-secondary focus:border-survey-orange focus:ring-1 focus:ring-survey-orange focus:outline-none"
                    @input="onSearchInput"
                />
                <span
                    class="material-symbols-outlined pointer-events-none absolute start-2.5 top-2 text-[20px] text-secondary"
                >
                    search
                </span>
            </form>

            <slot name="actions" />

            <button
                type="button"
                class="relative flex h-9 w-9 items-center justify-center rounded border-[1.5px] border-sand-tint bg-surface-container-lowest text-secondary transition-colors hover:bg-surface-container hover:text-on-surface"
                title="الإشعارات والعمليات"
                aria-label="الإشعارات والعمليات"
            >
                <span class="material-symbols-outlined text-[20px]"
                    >notifications</span
                >
                <span
                    v-if="hasUnreadNotifications"
                    class="absolute end-2 top-2 h-2 w-2 rounded-full bg-survey-orange ring-2 ring-surface-container-lowest"
                />
            </button>

            <div
                class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-on-primary"
            >
                <span class="material-symbols-outlined text-[18px]"
                    >person</span
                >
            </div>
        </div>
    </header>
</template>
