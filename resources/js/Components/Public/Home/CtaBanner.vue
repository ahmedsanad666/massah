<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const href = computed(() =>
    page.props.auth.user ? '/equipment/create' : '/login',
);
</script>

<template>
    <section class="px-margin-mobile py-12 md:px-6 lg:px-margin">
        <div class="mx-auto max-w-canvas">
            <div
                class="flex flex-col items-center justify-between gap-4 rounded-md border-2 border-dashed border-sand-tint bg-sand-tint/70 p-6 sm:flex-row"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-survey-orange text-on-primary"
                    >
                        <span class="material-symbols-outlined text-[26px]"
                            >post_add</span
                        >
                    </div>
                    <div>
                        <h3 class="text-body-md font-bold text-ink">
                            هل تملك جهازاً مساحياً ترغب ببيعه أو تأجيره؟
                        </h3>
                        <p class="mt-0.5 text-body-sm text-ink-muted">
                            انشر إعلانك مجاناً وتواصل مباشرة مع المهتمين.
                        </p>
                    </div>
                </div>
                <Link
                    :href="href"
                    class="inline-flex h-11 shrink-0 items-center rounded bg-survey-orange px-5 text-body-sm font-bold text-on-primary transition-colors hover:bg-survey-orange-hover"
                >
                    أضف إعلانك
                </Link>
            </div>
        </div>
    </section>
</template>
