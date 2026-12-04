<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const year = new Date().getFullYear();

const siteName = computed(() => page.props.site.name_ar?.trim() || 'مَسّاح');
const slogan = computed(() => page.props.site.slogan_ar?.trim() ?? '');
const logoUrl = computed(() => page.props.site.logo_url);
const postAdHref = computed(() =>
    page.props.auth.user ? '/equipment/create' : '/login',
);

const equipmentLinks = [
    { label: 'محطات رصد متكاملة', href: '/equipment' },
    { label: 'مستقبلات GNSS و RTK', href: '/equipment' },
    { label: 'موازين قامة وليزر', href: '/equipment' },
    { label: 'ماسحات ليزرية 3D', href: '/equipment' },
    { label: 'طائرات مسح جوي', href: '/equipment' },
    { label: 'حوامل ومواشير', href: '/equipment' },
];

const directoryLinks = [
    { label: 'دليل الشركات المعتمدة', href: '/companies' },
    { label: 'مراكز المعايرة', href: '/calibration-centers' },
    { label: 'التوكيلات الرسمية', href: '/companies' },
    { label: 'المكاتب الهندسية', href: '/companies' },
    { label: 'أضف شركتك مجاناً', href: '/register' },
];

const trustLinks = [
    { label: 'شهادات المعايرة', href: '/guide' },
    { label: 'دليل حماية المشتري من الأجهزة مجهولة المصدر', href: '/guide' },
    { label: 'شروط الاستخدام', href: '/guide' },
    { label: 'وثيقة السلامة الميدانية', href: '/guide' },
];
</script>

<template>
    <footer class="mt-16 w-full bg-ink text-sand">
        <div
            class="mx-auto max-w-canvas px-margin-mobile py-16 md:px-6 lg:px-margin"
        >
            <div class="border-b border-white/10 pb-8">
                <Link href="/" class="inline-flex items-center gap-3">
                    <img
                        v-if="logoUrl"
                        :src="logoUrl"
                        :alt="siteName"
                        class="h-9 w-auto max-w-16 object-contain"
                    />
                    <span
                        v-else
                        class="flex h-9 w-9 items-center justify-center rounded bg-survey-orange text-on-primary"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >polyline</span
                        >
                    </span>
                    <span class="text-headline-sm font-bold text-sand">
                        ◆ {{ siteName }}
                    </span>
                </Link>
                <p
                    class="mt-3 max-w-xl text-body-sm leading-relaxed text-sand-tint"
                >
                    {{
                        slogan ||
                        'المنصة الهندسية المتخصصة لتداول وتأجير وفحص أجهزة المساحة والجيوماتكس في مصر.'
                    }}
                </p>
                <p class="mt-3 text-body-sm font-bold text-survey-orange">
                    ◆ شبكة البيانات الجيوديسية المصرية
                </p>
            </div>

            <div
                class="grid grid-cols-1 gap-10 border-b border-white/10 py-10 lg:grid-cols-3"
            >
                <div>
                    <h3 class="mb-4 text-body-sm font-bold text-survey-orange">
                        ◆ سوق المعدات
                    </h3>
                    <ul class="space-y-2 text-body-sm text-sand-tint">
                        <li v-for="item in equipmentLinks" :key="item.label">
                            <Link
                                :href="item.href"
                                class="transition-colors hover:text-white hover:underline"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                    <Link
                        :href="postAdHref"
                        class="mt-4 inline-block text-body-sm font-bold text-sand hover:underline"
                    >
                        أضف إعلانك مجاناً
                    </Link>
                </div>

                <div class="space-y-8">
                    <div>
                        <h3
                            class="mb-4 text-body-sm font-bold text-survey-orange"
                        >
                            ◆ الشركات والدليل
                        </h3>
                        <ul class="space-y-2 text-body-sm text-sand-tint">
                            <li
                                v-for="item in directoryLinks"
                                :key="item.label"
                            >
                                <Link
                                    :href="item.href"
                                    class="transition-colors hover:text-white hover:underline"
                                >
                                    {{ item.label }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3
                            class="mb-4 text-body-sm font-bold text-survey-orange"
                        >
                            ◆ الاعتماد والوثائق
                        </h3>
                        <ul class="space-y-2 text-body-sm text-sand-tint">
                            <li v-for="item in trustLinks" :key="item.label">
                                <Link
                                    :href="item.href"
                                    class="transition-colors hover:text-white hover:underline"
                                >
                                    {{ item.label }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <div>
                    <h3 class="mb-4 text-body-sm font-bold text-survey-orange">
                        ◆ معلومات ميدانية
                    </h3>
                    <dl
                        class="space-y-3 font-mono text-label-code-md text-sand-tint"
                        dir="ltr"
                    >
                        <div>
                            <dt>النظام الإحداثي</dt>
                            <dd class="text-sand">ETRF2000 / UTM 36N</dd>
                        </div>
                        <div>
                            <dt>الإسقاط</dt>
                            <dd class="text-sand">Transverse Mercator</dd>
                        </div>
                        <div>
                            <dt>مركز المرجعية</dt>
                            <dd class="text-sand">القاهرة - مصر</dd>
                        </div>
                        <div>
                            <dt>جهة الاعتماد</dt>
                            <dd class="text-sand">نقابة المهندسين المصرية</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div
                class="flex flex-col gap-3 pt-6 text-body-sm text-sand-tint sm:flex-row sm:items-center sm:justify-between"
            >
                <p>
                    © {{ year }} منصة مسّاح الهندسية. جميع الحقوق محفوظة
                    للمهندسين المساحين في مصر.
                </p>
                <p class="flex flex-wrap gap-x-3 gap-y-1">
                    <Link href="/guide" class="hover:text-white hover:underline"
                        >كود الاعتماد والمصداقية</Link
                    >
                    <Link href="/guide" class="hover:text-white hover:underline"
                        >اتفاقية الاستخدام الهندسي</Link
                    >
                    <Link href="/guide" class="hover:text-white hover:underline"
                        >وثيقة السلامة الميدانية</Link
                    >
                </p>
            </div>
        </div>
    </footer>
</template>
