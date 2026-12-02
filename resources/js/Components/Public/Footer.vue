<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();

const categoryLinks = [
    { label: 'محطات الرصد المتكاملة (Total Stations)', href: '#' },
    { label: 'أجهزة الميزان الدقيق والليزر (Optical Levels)', href: '#' },
    { label: 'منظومات الأقمار الصناعية (GNSS & RTK)', href: '#' },
    { label: 'طائرات المسح الجوي والدرون (Survey Drones)', href: '#' },
    { label: 'ملحقات التثبيت والعواكس والأوتاد', href: '#' },
];

const trustLinks = [
    { label: 'شهادات المعايرة السنوية المعتمدة', href: '#' },
    { label: 'فحص استقامة المحاور ومعامل الخطأ المليمتري', href: '#' },
    { label: 'دليل حماية المشترين من الأجهزة مجهولة المصدر', href: '#' },
    { label: 'شروط قيد المكاتب الهندسية وشركات المقاولات', href: '#' },
];
</script>

<template>
    <footer
        class="mt-16 w-full border-t border-sand-tint/80 bg-sand-tint pt-12 pb-8"
    >
        <div class="mx-auto max-w-canvas px-margin-mobile md:px-6 lg:px-margin">
            <div
                class="grid grid-cols-1 gap-8 border-b border-sand/70 pb-10 md:grid-cols-4"
            >
                <!-- Brand Summary -->
                <div class="space-y-3 md:col-span-1">
                    <div class="flex items-center gap-2">
                        <div
                            class="flex h-6 w-6 items-center justify-center rounded-sm bg-survey-orange font-mono text-xs font-bold text-on-primary"
                        >
                            <span class="material-symbols-outlined text-[14px]"
                                >polyline</span
                            >
                        </div>
                        <span class="text-headline-sm font-bold text-ink"
                            >مَسّاح</span
                        >
                    </div>

                    <p class="text-body-sm leading-relaxed text-ink-muted">
                        المنصة الهندسية المتخصصة لتداول وتأجير وفحص أجهزة
                        المساحة والجيوماتكس في جمهورية مصر العربية وفق المعايير
                        المساحية المعتمدة.
                    </p>

                    <div
                        class="flex items-center gap-2 pt-1 font-mono text-label-code-md text-ink-muted"
                    >
                        <span
                            class="inline-block h-2 w-2 rounded-full bg-verified-green"
                        />
                        <span>شبكة الربط الجيوديسي الميداني</span>
                    </div>
                </div>

                <!-- Main Categories -->
                <div class="space-y-3">
                    <h3
                        class="flex items-center gap-1.5 font-mono text-label-code-md font-bold tracking-wider text-ink uppercase"
                    >
                        <span class="inline-block h-3 w-1 bg-survey-orange" />
                        <span>الأقسام الرئيسية</span>
                    </h3>
                    <ul class="space-y-2 text-body-sm text-ink-muted">
                        <li v-for="item in categoryLinks" :key="item.label">
                            <Link
                                :href="item.href"
                                class="transition-colors hover:text-ink"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Verification & Standards -->
                <div class="space-y-3">
                    <h3
                        class="flex items-center gap-1.5 font-mono text-label-code-md font-bold tracking-wider text-ink uppercase"
                    >
                        <span class="inline-block h-3 w-1 bg-survey-orange" />
                        <span>الاعتماد والرقابة</span>
                    </h3>
                    <ul class="space-y-2 text-body-sm text-ink-muted">
                        <li v-for="item in trustLinks" :key="item.label">
                            <Link
                                :href="item.href"
                                class="transition-colors hover:text-ink"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Field Telemetry Card -->
                <div class="space-y-3">
                    <h3
                        class="flex items-center gap-1.5 font-mono text-label-code-md font-bold tracking-wider text-ink uppercase"
                    >
                        <span class="inline-block h-3 w-1 bg-survey-orange" />
                        <span>معلومات ميدانية</span>
                    </h3>
                    <div
                        class="space-y-2 rounded border border-sand-tint bg-sand p-3.5 font-mono text-label-code-md text-ink-muted"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span>النظام المرجعي:</span>
                            <span class="font-semibold text-ink" dir="ltr">
                                ETRF2000 / UTM 36N
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>مركز المعايرة:</span>
                            <span class="font-semibold text-ink"
                                >القاهرة - الجيزة</span
                            >
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>حالة التراخيص:</span>
                            <span class="font-semibold text-verified-green">
                                نقابة المهندسين المصرية
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Legal Bar -->
            <div
                class="flex flex-col items-center justify-between gap-4 pt-6 font-mono text-body-sm text-ink-muted md:flex-row"
            >
                <p>
                    © {{ currentYear }} منصة مسّاح الهندسية. جميع الحقوق محفوظة
                    للمهندسين المساحين في مصر.
                </p>
                <div class="flex flex-wrap items-center gap-6">
                    <Link href="#" class="transition-colors hover:text-ink">
                        وثيقة السلامة الميدانية
                    </Link>
                    <Link href="#" class="transition-colors hover:text-ink">
                        اتفاقية الاستخدام الهندسي
                    </Link>
                    <Link href="#" class="transition-colors hover:text-ink">
                        كود الاعتماد والمطابقة
                    </Link>
                </div>
            </div>
        </div>
    </footer>
</template>
