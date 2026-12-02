<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        title?: string;
        heading: string;
        subtitle?: string;
        heroTitle?: string;
        heroDescription?: string;
    }>(),
    {
        title: undefined,
        subtitle: undefined,
        heroTitle: 'انضم إلى شبكة مَسّاح',
        heroDescription:
            'المنصة الوطنية المعتمدة لتبادل وتأجير وفحص أجهزة القياس المساحي في جمهورية مصر العربية. تواصل مباشر بين مهندسي المساحة والمكاتب الاستشارية.',
    },
);

// WHY: Static positions keep the server render and the browser on the same drawing.
const backdrop: { id: string; file: string; class: string; rotate: string }[] =
    [
        {
            id: 'total-station-a',
            file: 'total-station.svg',
            class: 'top-[2%] start-[6%] w-32 opacity-[0.05]',
            rotate: '-18deg',
        },
        {
            id: 'survey-flag-a',
            file: 'survey-flag.svg',
            class: 'top-[22%] start-[28%] w-12 opacity-[0.08]',
            rotate: '24deg',
        },
        {
            id: 'measuring-tape-a',
            file: 'measuring-tape.svg',
            class: 'bottom-[14%] start-[8%] w-24 opacity-[0.04]',
            rotate: '-28deg',
        },
        {
            id: 'optical-level-a',
            file: 'optical-level.svg',
            class: 'top-[62%] start-[3%] w-20 opacity-[0.06]',
            rotate: '16deg',
        },
        {
            id: 'gnss-receiver-a',
            file: 'gnss-receiver.svg',
            class: 'bottom-[30%] start-[34%] w-16 opacity-[0.05]',
            rotate: '-12deg',
        },
        {
            id: 'survey-drone-a',
            file: 'survey-drone.svg',
            class: 'top-[4%] end-[22%] w-24 opacity-[0.2]',
            rotate: '32deg',
        },
        {
            id: 'theodolite-a',
            file: 'theodolite.svg',
            class: 'top-[20%] end-[6%] w-28 opacity-[0.09]',
            rotate: '-22deg',
        },
        {
            id: 'survey-prism-a',
            file: 'survey-prism.svg',
            class: 'top-[48%] end-[40%] w-12 opacity-[.1]',
            rotate: '40deg',
        },
        {
            id: 'leveling-staff-a',
            file: 'leveling-staff.svg',
            class: 'bottom-[10%] end-[8%] w-16 opacity-[0.09]',
            rotate: '-36deg',
        },
        {
            id: 'survey-wheel-a',
            file: 'survey-wheel.svg',
            class: 'bottom-[55%] end-[30%] w-20 opacity-[0.1]',
            rotate: '10deg',
        },
        {
            id: 'total-station-b',
            file: 'total-station.svg',
            class: 'bottom-[8%] end-[46%] w-32 opacity-[0.1]',
            rotate: '6deg',
        },
        {
            id: 'gnss-receiver-b',
            file: 'gnss-receiver.svg',
            class: 'top-[70%] end-[4%] w-12 opacity-[0.06]',
            rotate: '-44deg',
        },
        {
            id: 'survey-prism-b',
            file: 'survey-prism.svg',
            class: 'top-[14%] start-[38%] w-16 opacity-[0.09]',
            rotate: '8deg',
        },
        {
            id: 'survey-drone-b',
            file: 'survey-drone.svg',
            class: 'bottom-[42%] start-[16%] w-20 opacity-[0.08]',
            rotate: '-40deg',
        },
        {
            id: 'theodolite-b',
            file: 'theodolite.svg',
            class: 'top-[10%] end-[40%] w-24 opacity-[.2]',
            rotate: '18deg',
        },
    ];

// WHY: Files live in public/, so they are fetched once and inlined so currentColor follows the wrapper's color.
const svgMarkup = ref<Record<string, string>>({});

onMounted(async () => {
    const files = [...new Set(backdrop.map((piece) => piece.file))];
    const entries = await Promise.all(
        files.map(async (file) => {
            const response = await fetch(`/svg/survey-equipment/${file}`);
            return [file, response.ok ? await response.text() : ''] as const;
        }),
    );
    svgMarkup.value = Object.fromEntries(entries);
});

const highlights = [
    { icon: 'add_circle', title: 'أضف معداتك', caption: 'توتال ستيشن' },
    { icon: 'verified', title: 'معايرة موثقة', caption: 'حسابات معتمدة' },
    { icon: 'engineering', title: 'شبكة مهندسين', caption: '27 محافظة' },
    { icon: 'shield', title: 'تواصل مباشر', caption: 'عبر واتساب' },
];
</script>

<template>
    <Head v-if="title" :title="title" />

    <main
        class="flex min-h-screen w-full flex-col bg-surface font-sans text-on-surface antialiased md:flex-row lg:h-screen lg:overflow-hidden"
    >
        <!-- Start Half (Form Side in RTL) -->
        <section
            class="relative flex w-full flex-col justify-between overflow-y-auto bg-surface-container-lowest p-6 sm:p-10 md:w-3/5 lg:w-1/2 lg:p-14"
        >
            <!-- Top Mobile Accent Strip -->
            <div
                class="absolute inset-x-0 top-0 z-10 h-1.5 bg-survey-orange md:hidden"
            />

            <!-- Centered Form Slot -->
            <div class="relative z-10 mx-auto my-auto w-full max-w-md py-4">
                <div class="mb-8 flex items-center justify-between gap-3">
                    <Link href="/" class="flex items-center gap-2">
                        <span
                            class="text-2xl leading-none font-bold text-survey-orange select-none"
                            >◆</span
                        >
                        <span
                            class="text-headline-md font-bold tracking-tight text-on-surface"
                            >مَسّاح</span
                        >
                    </Link>
                </div>

                <div class="mb-8 text-center">
                    <h1
                        class="text-headline-lg-mobile font-bold text-on-surface md:text-headline-lg"
                    >
                        {{ heading }}
                    </h1>
                    <p
                        v-if="subtitle"
                        class="mt-1.5 text-body-md text-secondary"
                    >
                        {{ subtitle }}
                    </p>
                </div>

                <slot />
            </div>

            <!-- Bottom Back Link -->
            <div
                class="relative z-10 flex items-center justify-between pt-6 text-body-sm text-secondary"
            >
                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 transition-colors hover:text-on-surface"
                >
                    <span
                        class="material-symbols-outlined text-[18px] rtl:rotate-180"
                        >arrow_back</span
                    >
                    <span>العودة إلى سوق المعدات</span>
                </Link>
            </div>
        </section>

        <!-- End Half (Geodetic Branding Panel) -->
        <section
            class="relative hidden flex-col justify-between overflow-hidden bg-inverse-surface p-8 text-inverse-on-surface select-none md:flex md:w-2/5 lg:w-1/2 lg:p-14"
        >
            <div
                class="pointer-events-none absolute -start-24 -top-24 h-96 w-96 rounded-full bg-survey-orange/20 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -end-6 -bottom-8 text-[140px] leading-none font-bold tracking-tighter text-surface-container-lowest opacity-[0.06]"
            >
                مَسّاح
            </div>

            <!-- Telemetry Stamp -->
            <header class="relative z-10 flex flex-col gap-2">
                <!-- Field Benchmark Scale -->
                <div
                    class="flex w-full items-center justify-between pt-4 font-mono text-label-code-sm text-surface-container-high/45"
                    dir="ltr"
                >
                    <span>0.00m</span>
                    <span class="h-1.5 w-px bg-surface-container-high/30" />
                    <span>25.00m</span>
                    <span class="h-1.5 w-px bg-surface-container-high/30" />
                    <span>50.00m</span>
                    <span class="h-1.5 w-px bg-surface-container-high/30" />
                    <span>75.00m</span>
                    <span class="h-1.5 w-px bg-surface-container-high/30" />
                    <span>100.00m</span>
                </div>
                <div class="h-px w-full bg-surface-container-high/20" />
            </header>

            <!-- Center Reticle & Value Props -->
            <div
                class="relative z-10 mx-auto my-auto flex max-w-lg flex-col items-center py-8 text-center"
            >
                <div
                    class="relative mb-6 flex h-20 w-20 items-center justify-center"
                >
                    <div
                        class="absolute inset-0 animate-pulse rounded-full border border-survey-orange/40"
                    />
                    <div
                        class="absolute inset-2 rounded-full border border-surface-container-lowest/20"
                    />
                    <div class="absolute h-px w-full bg-survey-orange/60" />
                    <div class="absolute h-full w-px bg-survey-orange/60" />
                    <div
                        class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full bg-survey-orange text-on-primary shadow-md"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >explore</span
                        >
                    </div>
                </div>

                <h2
                    class="mb-4 text-headline-lg font-bold tracking-tight text-surface-container-lowest lg:text-headline-xl"
                >
                    {{ heroTitle }}
                </h2>
                <p
                    class="mb-10 max-w-md text-body-md leading-relaxed text-surface-container-high/85"
                >
                    {{ heroDescription }}
                </p>

                <div class="grid w-full grid-cols-2 gap-3 lg:grid-cols-4">
                    <div
                        v-for="(item, index) in highlights"
                        :key="item.title"
                        class="tactical-card flex flex-col items-center justify-center rounded-md bg-surface-container-lowest/10 p-3.5 text-center backdrop-blur-md"
                        :style="{ animationDelay: `${index * 0.8}s` }"
                    >
                        <div
                            class="mb-2 flex h-8 w-8 items-center justify-center rounded bg-survey-orange/20 text-survey-orange"
                        >
                            <span
                                class="material-symbols-outlined text-[20px]"
                                >{{ item.icon }}</span
                            >
                        </div>
                        <span
                            class="text-body-sm leading-tight font-bold text-surface-container-lowest"
                        >
                            {{ item.title }}
                        </span>
                        <span
                            class="mt-1 font-mono text-label-code-sm text-surface-container-high/60"
                        >
                            {{ item.caption }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Station Status Footer -->
            <footer
                class="relative z-10 flex items-center justify-between pt-4 text-body-sm text-surface-container-high/70"
            >
                <div
                    class="flex items-center gap-2 font-mono text-label-code-md"
                    dir="ltr"
                >
                    <span class="h-2 w-2 rounded-full bg-verified-green" />
                    <span>MASSAH // EGYPT</span>
                </div>
            </footer>
        </section>

        <!-- WHY: Last in DOM so it paints above the opaque panel backgrounds; content lifts itself with z-10. -->
        <div
            class="pointer-events-none fixed inset-0 z-0 overflow-hidden"
            aria-hidden="true"
        >
            <div
                v-for="piece in backdrop"
                :key="piece.id"
                class="absolute text-survey-orange [&>svg]:h-auto [&>svg]:w-full"
                :class="piece.class"
                :style="{ transform: `rotate(${piece.rotate})` }"
                v-html="svgMarkup[piece.file] ?? ''"
            />
        </div>
    </main>
</template>

<style scoped>
/* Same stagger as Theme/Auth/register.html: each card floats, offset by 0.8s. */
@keyframes tactical-float {
    0%,
    100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-9px);
    }
}

.tactical-card {
    animation: tactical-float 4s ease-in-out infinite;
}
</style>
