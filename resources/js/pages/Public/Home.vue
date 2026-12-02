<script setup lang="ts">
import { ref } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

type Direction = 'all' | 'offer' | 'request';
type Deal = 'all' | 'sale' | 'rent';

const direction = ref<Direction>('all');
const deal = ref<Deal>('all');
const query = ref('');
const category = ref('');
const governorate = ref('');

const directions: { id: Direction; label: string }[] = [
    { id: 'all', label: 'الكل (عرض وطلب)' },
    { id: 'offer', label: 'عروض متاحة (معدات جاهزة)' },
    { id: 'request', label: 'طلبات شراء واستئجار' },
];

const deals: { id: Deal; label: string }[] = [
    { id: 'all', label: 'الكل' },
    { id: 'sale', label: 'بيع وشراء' },
    { id: 'rent', label: 'إيجار ميداني' },
];

const categories = [
    { value: 'ts', label: 'محطات رصد متكاملة (Total Stations)' },
    { value: 'gps', label: 'مستقبلات أقمار (GNSS & RTK)' },
    { value: 'lvl', label: 'موازين قامة بصرية ورقمية (Levels)' },
    { value: 'drn', label: 'طائرات تصوير جوي (Survey Drones)' },
    { value: 'tls', label: 'ماسحات ليزرية ثلاثية (Laser Scanners)' },
    { value: 'acc', label: 'ملحقات ومواشير وترايبود (Accessories)' },
];

const governorates = [
    'القاهرة',
    'الجيزة',
    'الإسكندرية',
    'الشرقية',
    'أسيوط',
    'البحر الأحمر',
    'الدقهلية',
    'البحيرة',
    'المنوفية',
];

const tags = [
    '#Leica_TS16',
    '#Trimble_R12i',
    '#Topcon_GM55',
    '#Sokkia_CX105',
    '#DJI_M300_RTK',
    '#ميزان_ليكا_NA730',
];

const metrics = [
    { icon: 'architecture', value: '1,480+', label: 'جهاز مساحي مسجل' },
    { icon: 'workspace_premium', value: '100%', label: 'شهادات فحص ومعايرة' },
    { icon: 'apartment', value: '94', label: 'مكتب وتوكيل هندسي معتمد' },
    { icon: 'handshake', value: '0%', label: 'عمولات وسيط أو رسوم خفية' },
];

const categoryCards = [
    {
        icon: 'biotech',
        title: 'محطات رصد متكاملة',
        caption: 'Total Stations',
        count: '412 جهاز متوفر',
    },
    {
        icon: 'satellite_alt',
        title: 'مستقبلات أقمار و RTK',
        caption: 'GNSS Systems',
        count: '289 نظام رصد',
    },
    {
        icon: 'straighten',
        title: 'موازين قامة وليزر',
        caption: 'Optical & Digital Levels',
        count: '340 ميزان',
    },
    {
        icon: 'flight',
        title: 'طائرات درونز مساحية',
        caption: 'UAV & Photogrammetry',
        count: '74 طائرة',
    },
    {
        icon: 'scanner',
        title: 'ماسحات ليزرية 3D',
        caption: 'Terrestrial Scanners',
        count: '52 ماسح أرضي',
    },
    {
        icon: 'construction',
        title: 'حوامل ومواشير وقامات',
        caption: 'Prisms & Tribrachs',
        count: '510 قطعة',
    },
];

const listings = [
    {
        icon: 'biotech',
        badge: 'عرض بيع',
        brand: 'Leica Geosystems',
        code: 'LEICA-TS16-R10',
        title: 'محطة رصد متكاملة Leica TS16 Robotic Total Station 1" R1000',
        condition: 'بحالة ممتازة - معايرة حديثة 2025',
        extras: 'وحدة تحكم CS20 + عاكس 360° + ترايبود',
        place: 'الجيزة - الدقي',
    },
    {
        icon: 'satellite_alt',
        badge: 'عرض إيجار',
        brand: 'Trimble',
        code: 'TRIMBLE-R12I',
        title: 'مستقبل Trimble R12i GNSS للرصد المتحرك وقاعدة RTK',
        condition: 'جاهز للعمل الميداني',
        extras: 'عصا كربون + جهاز تجميع بيانات',
        place: 'القاهرة - المهندسين',
    },
    {
        icon: 'straighten',
        badge: 'عرض بيع',
        brand: 'Leica Geosystems',
        code: 'LEICA-NA730',
        title: 'ميزان قامة Leica NA730 Plus مع شهادة معايرة',
        condition: 'مستعمل بحالة جيدة',
        extras: 'قامة ألومنيوم + غطاء حماية',
        place: 'الإسكندرية',
    },
];

const offices = [
    {
        mark: 'DEL',
        kind: 'توكيل وموزع',
        name: 'الدلتا للأجهزة المساحية والهندسية',
        nameEn: 'Delta Geomatics Egypt',
        about: 'وكيل توريد وصيانة أجهزة Leica و Trimble، ومختبر معايرة للمحاور الرأسية والأفقية.',
        place: 'القاهرة - المهندسين',
    },
    {
        mark: 'TAB',
        kind: 'صيانة ومعايرة',
        name: 'تبارك للمساحة ونظم المعلومات',
        nameEn: 'Tabarak Surveying Center',
        about: 'مركز لفحص دقة زوايا الرصد وموازين ومحطات Sokkia و Topcon.',
        place: 'الجيزة - فيصل',
    },
    {
        mark: 'NIL',
        kind: 'إيجار ومبيعات',
        name: 'النيل للمساحة والحلول الجيوديسية',
        nameEn: 'Nile Geodetic Solutions',
        about: 'توريد وإيجار محطات الرصد ومستقبلات الأقمار لمشاريع الطرق والمساحة.',
        place: 'القاهرة',
    },
    {
        mark: 'CAI',
        kind: 'مستلزمات وملحقات',
        name: 'كايرو مساح للتجهيزات الهندسية',
        nameEn: 'Cairo Massah Supplies',
        about: 'مواشير وحوامل وقامات وملحقات الرصد للمكاتب الهندسية.',
        place: 'الجيزة',
    },
];

const steps = [
    {
        n: '01',
        tone: 'bg-ink',
        title: 'تصفح أو اطلب جهازك',
        body: 'ابحث بين الأجهزة المعروضة للبيع أو الإيجار بالموديل والمحافظة، أو انشر طلبك بمواصفات الدقة المطلوبة.',
        code: 'QUERY_SURVEY_BASE',
    },
    {
        n: '02',
        tone: 'bg-survey-orange',
        title: 'تواصل مباشرة بدون وسيط',
        body: 'تواصل عبر واتساب مع المهندس أو المكتب المالك للجهاز، وتفاوض على السعر ومدة التعاقد.',
        code: 'DIRECT_WHATSAPP_LINK',
    },
    {
        n: '03',
        tone: 'bg-verified-green',
        title: 'افحص وعاين واستلم',
        body: 'عاين الجهاز، راجع شهادة المعايرة والرقم المسلسل والملحقات، وأتمم الاتفاق مباشرة.',
        code: 'CALIBRATION_CHECK',
    },
];

function search(): void {
    // Listings index is the next public slice. The form stays on this page until then.
}
</script>

<template>
    <PublicLayout title="سوق المعدات المساحية">
        <div class="bg-sand text-ink">
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-tint bg-sand-tint px-margin-mobile py-2 font-mono text-body-sm text-ink-muted md:px-6 lg:px-margin"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex items-center gap-1.5 font-bold text-ink">
                        <span
                            class="inline-block h-2.5 w-2.5 animate-pulse rounded-full bg-survey-orange"
                        />
                        سجل الميدان الإلكتروني: مِصْر
                    </span>
                    <span class="hidden md:inline" dir="ltr">EGS-CAD-2025</span>
                    <span class="hidden sm:inline" dir="ltr"
                        >UTM Zone 36N (WGS84)</span
                    >
                </div>
                <span
                    class="rounded border border-sand-tint bg-surface px-2 py-0.5 font-bold text-survey-orange"
                >
                    بدون أسعار علنية (تواصل مباشر)
                </span>
            </div>

            <section
                class="relative overflow-hidden border-b border-sand-tint px-margin-mobile py-10 md:px-6 lg:px-margin"
            >
                <div class="dot-pattern pointer-events-none absolute inset-0" />
                <div class="relative mx-auto max-w-canvas">
                    <div class="mx-auto mb-8 max-w-3xl text-center">
                        <div
                            class="mb-4 inline-flex items-center gap-2 rounded-full border border-sand-tint bg-sand-tint/70 px-3 py-1.5 font-mono text-body-sm text-ink-muted"
                        >
                            <span
                                class="h-2 w-2 rounded-full bg-survey-orange"
                            />
                            <span>
                                المنصة المساحية للمعدات والحلول الجيوديسية في
                                مصر
                            </span>
                            <span class="font-bold text-survey-orange" dir="ltr"
                                >BM 18.42m</span
                            >
                        </div>
                        <h1
                            class="text-headline-lg-mobile font-bold text-ink md:text-headline-lg lg:text-headline-xl"
                        >
                            سوق الأجهزة والمعدات المساحية في مصر
                        </h1>
                        <p class="mt-3 text-body-lg text-ink-muted">
                            منصة المهندسين والمساحين لتداول وتأجير وفحص محطات
                            الرصد، مستقبلات
                            <span class="font-mono" dir="ltr">GNSS/RTK</span>،
                            وموازين القامة، مع تواصل مباشر دون وسيط.
                        </p>
                    </div>

                    <form
                        class="relative rounded-md border-2 border-sand-tint bg-surface-container-lowest p-4 shadow-card-hover sm:p-6"
                        @submit.prevent="search"
                    >
                        <div
                            class="absolute end-6 -top-3.5 inline-flex items-center gap-1.5 rounded bg-survey-orange px-3 py-0.5 font-mono text-label-code-sm font-bold text-on-primary"
                            dir="ltr"
                        >
                            <span class="material-symbols-outlined text-[13px]"
                                >location_searching</span
                            >
                            SEARCH_FILTER
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-tint pb-3"
                        >
                            <div
                                class="flex flex-wrap items-center gap-1 rounded-md border border-sand-tint bg-sand-tint/60 p-1 text-body-sm font-semibold"
                            >
                                <button
                                    v-for="item in directions"
                                    :key="item.id"
                                    type="button"
                                    class="rounded px-4 py-1.5 transition-colors"
                                    :class="
                                        direction === item.id
                                            ? 'bg-ink text-on-primary'
                                            : 'text-ink hover:bg-surface-container-lowest/70'
                                    "
                                    @click="direction = item.id"
                                >
                                    {{ item.label }}
                                </button>
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-2 text-body-sm text-ink-muted"
                            >
                                <span class="font-mono text-ink"
                                    >نوع المعاملة:</span
                                >
                                <label
                                    v-for="item in deals"
                                    :key="item.id"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded border border-sand-tint px-2.5 py-1"
                                    :class="
                                        deal === item.id
                                            ? 'bg-surface-container-lowest text-ink'
                                            : 'bg-sand/50 text-ink'
                                    "
                                >
                                    <input
                                        v-model="deal"
                                        class="accent-survey-orange"
                                        type="radio"
                                        name="deal"
                                        :value="item.id"
                                    />
                                    <span>{{ item.label }}</span>
                                </label>
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-3 pt-4 md:grid-cols-12"
                        >
                            <div class="md:col-span-5">
                                <label
                                    for="home-query"
                                    class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                                >
                                    اسم الجهاز أو الموديل
                                </label>
                                <div class="relative">
                                    <span
                                        class="material-symbols-outlined pointer-events-none absolute start-3 top-2.5 text-[20px] text-survey-orange"
                                    >
                                        search
                                    </span>
                                    <input
                                        id="home-query"
                                        v-model="query"
                                        type="text"
                                        dir="auto"
                                        placeholder="مثلاً: Total Station Leica TS16"
                                        class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 ps-10 pe-3 text-body-sm text-ink placeholder:text-ink-muted/60 focus:border-survey-orange focus:bg-surface-container-lowest focus:outline-none"
                                    />
                                </div>
                            </div>
                            <div class="md:col-span-3">
                                <label
                                    for="home-category"
                                    class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                                >
                                    تصنيف المعدة
                                </label>
                                <select
                                    id="home-category"
                                    v-model="category"
                                    class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 px-3 text-body-sm text-ink focus:border-survey-orange focus:outline-none"
                                >
                                    <option value="">
                                        جميع التصنيفات الهندسية
                                    </option>
                                    <option
                                        v-for="item in categories"
                                        :key="item.value"
                                        :value="item.value"
                                    >
                                        {{ item.label }}
                                    </option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label
                                    for="home-governorate"
                                    class="mb-1 block font-mono text-label-code-md font-bold text-ink-muted"
                                >
                                    المحافظة
                                </label>
                                <select
                                    id="home-governorate"
                                    v-model="governorate"
                                    class="h-11 w-full rounded-md border-[1.5px] border-sand-tint bg-sand/30 px-3 text-body-sm text-ink focus:border-survey-orange focus:outline-none"
                                >
                                    <option value="">كل المحافظات</option>
                                    <option
                                        v-for="name in governorates"
                                        :key="name"
                                        :value="name"
                                    >
                                        {{ name }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex items-end md:col-span-2">
                                <button
                                    type="submit"
                                    class="flex h-11 w-full items-center justify-center gap-2 rounded-md bg-survey-orange text-body-sm font-bold text-on-primary transition-colors hover:bg-survey-orange-hover"
                                >
                                    <span
                                        class="material-symbols-outlined text-[19px]"
                                        >explore</span
                                    >
                                    ابحث في المعدات
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-3">
                            <span
                                class="font-mono text-label-code-md text-ink-muted"
                            >
                                بحث متكرر:
                            </span>
                            <button
                                v-for="tag in tags"
                                :key="tag"
                                type="button"
                                class="rounded border border-sand-tint bg-sand/60 px-2.5 py-1 font-mono text-label-code-md text-ink"
                                dir="ltr"
                                @click="query = tag.replace('#', '')"
                            >
                                {{ tag }}
                            </button>
                        </div>
                    </form>

                    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div
                            v-for="item in metrics"
                            :key="item.label"
                            class="flex items-center gap-3 rounded-md border border-sand-tint bg-surface-container/60 p-3"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded bg-survey-orange/10 text-survey-orange"
                            >
                                <span
                                    class="material-symbols-outlined text-[20px]"
                                    >{{ item.icon }}</span
                                >
                            </div>
                            <div>
                                <div
                                    class="font-mono text-body-lg font-bold text-ink"
                                    dir="ltr"
                                >
                                    {{ item.value }}
                                </div>
                                <div class="text-label-code-md text-ink-muted">
                                    {{ item.label }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                class="mx-auto w-full max-w-canvas px-margin-mobile py-12 md:px-6 lg:px-margin"
            >
                <div
                    class="mb-8 flex items-center justify-between border-b-2 border-dashed border-sand-tint pb-3"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="inline-block h-3 w-3 rotate-45 bg-survey-orange"
                        />
                        <h2 class="text-headline-md font-bold text-ink">
                            التصنيفات المساحية الرئيسية
                        </h2>
                        <span
                            class="rounded bg-sand-tint px-2.5 py-0.5 font-mono text-label-code-md text-ink-muted"
                            dir="ltr"
                        >
                            CAT_SPEC_V2
                        </span>
                    </div>
                </div>
                <div
                    class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6"
                >
                    <article
                        v-for="item in categoryCards"
                        :key="item.title"
                        class="flex flex-col items-center rounded-md border-2 border-sand-tint bg-surface-container-lowest p-4 text-center"
                    >
                        <div
                            class="mb-3 flex h-14 w-14 items-center justify-center rounded-md bg-sand-tint/70 text-ink"
                        >
                            <span
                                class="material-symbols-outlined text-[30px]"
                                >{{ item.icon }}</span
                            >
                        </div>
                        <h3 class="mb-1 text-body-sm font-bold text-ink">
                            {{ item.title }}
                        </h3>
                        <p
                            class="font-mono text-label-code-md text-ink-muted"
                            dir="ltr"
                        >
                            {{ item.caption }}
                        </p>
                        <span
                            class="mt-3 rounded bg-sand/60 px-2 py-0.5 font-mono text-label-code-sm text-ink-muted"
                        >
                            {{ item.count }}
                        </span>
                    </article>
                </div>
            </section>

            <section
                class="border-y border-sand-tint bg-sand/40 px-margin-mobile py-10 md:px-6 lg:px-margin"
            >
                <div class="mx-auto max-w-canvas">
                    <div class="mb-8">
                        <div
                            class="flex items-center gap-2 font-mono text-label-code-md font-bold text-survey-orange"
                            dir="ltr"
                        >
                            <span
                                class="inline-block h-1 w-2.5 bg-survey-orange"
                            />
                            VERIFIED_HARDWARE_INDEX
                        </div>
                        <h2
                            class="mt-1 text-headline-md font-bold text-ink md:text-headline-lg"
                        >
                            أحدث إعلانات الأجهزة والمعدات المساحية
                        </h2>
                        <p class="mt-1 text-body-sm text-ink-muted">
                            نماذج من شكل بطاقة الإعلان. الإعلانات الحقيقية ستظهر هنا
                            بعد ربط وحدة الإعلانات.
                        </p>
                    </div>
                    <div
                        class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="item in listings"
                            :key="item.code"
                            class="flex flex-col justify-between overflow-hidden rounded-md border-2 border-sand-tint bg-surface-container-lowest"
                        >
                            <div>
                                <div
                                    class="relative flex h-40 items-center justify-center bg-sand-tint"
                                >
                                    <span
                                        class="material-symbols-outlined text-[64px] text-ink/30"
                                        >{{ item.icon }}</span
                                    >
                                    <span
                                        class="absolute start-3 top-3 inline-flex items-center gap-1 rounded bg-survey-orange px-2.5 py-1 font-mono text-label-code-md font-bold text-on-primary"
                                    >
                                        {{ item.badge }}
                                    </span>
                                    <span
                                        class="absolute end-2 bottom-2 rounded bg-surface-container-lowest/90 px-2 py-0.5 font-mono text-label-code-md font-bold text-ink"
                                        dir="ltr"
                                    >
                                        {{ item.brand }}
                                    </span>
                                </div>
                                <div class="p-5">
                                    <div
                                        class="mb-1.5 flex items-center justify-between font-mono text-label-code-md text-ink-muted"
                                    >
                                        <span dir="ltr">{{ item.code }}</span>
                                        <span
                                            class="font-bold text-verified-green"
                                            >معايرة سارية</span
                                        >
                                    </div>
                                    <h3 class="text-body-md font-bold text-ink">
                                        {{ item.title }}
                                    </h3>
                                    <dl
                                        class="mt-3 space-y-1.5 text-body-sm text-ink-muted"
                                    >
                                        <div
                                            class="flex items-center justify-between gap-3 border-b border-dashed border-sand-tint py-1"
                                        >
                                            <dt>الحالة الفنية</dt>
                                            <dd
                                                class="text-end font-semibold text-ink"
                                            >
                                                {{ item.condition }}
                                            </dd>
                                        </div>
                                        <div
                                            class="flex items-center justify-between gap-3 border-b border-dashed border-sand-tint py-1"
                                        >
                                            <dt>الملحقات</dt>
                                            <dd class="text-end text-ink">
                                                {{ item.extras }}
                                            </dd>
                                        </div>
                                        <div
                                            class="flex items-center justify-between gap-3 py-1"
                                        >
                                            <dt>الموقع</dt>
                                            <dd class="font-semibold text-ink">
                                                {{ item.place }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between gap-3 border-t border-sand-tint bg-sand/30 p-4"
                            >
                                <div>
                                    <div
                                        class="font-mono text-label-code-sm text-ink-muted"
                                    >
                                        نظام السعر
                                    </div>
                                    <div
                                        class="text-body-sm font-bold text-ink"
                                    >
                                        السعر عند التواصل
                                    </div>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md bg-whatsapp-green px-3.5 py-2 text-body-sm font-bold text-on-primary"
                                >
                                    <span
                                        class="material-symbols-outlined text-[16px]"
                                        >chat</span
                                    >
                                    واتساب
                                </span>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section
                class="mx-auto w-full max-w-canvas px-margin-mobile py-14 md:px-6 lg:px-margin"
            >
                <div
                    class="mb-8 border-b-2 border-dashed border-sand-tint pb-3"
                >
                    <div
                        class="flex items-center gap-2 font-mono text-label-code-md font-bold text-survey-orange"
                        dir="ltr"
                    >
                        AUTHORIZED_SERVICE_HUBS
                    </div>
                    <h2 class="mt-1 text-headline-md font-bold text-ink">
                        الشركات والتوكيلات ومختبرات المعايرة
                    </h2>
                </div>
                <div
                    class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <article
                        v-for="office in offices"
                        :key="office.mark"
                        class="flex flex-col justify-between rounded-md border-2 border-sand-tint bg-surface-container-lowest p-5"
                    >
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <span
                                    class="flex h-10 w-10 items-center justify-center rounded-md bg-sand-tint font-mono text-body-sm font-bold text-ink"
                                    dir="ltr"
                                >
                                    {{ office.mark }}
                                </span>
                                <span
                                    class="rounded border border-sand-tint bg-sand/70 px-2 py-0.5 font-mono text-label-code-sm font-semibold text-ink"
                                >
                                    {{ office.kind }}
                                </span>
                            </div>
                            <h3 class="text-body-md font-bold text-ink">
                                {{ office.name }}
                            </h3>
                            <p
                                class="mt-0.5 font-mono text-label-code-md text-ink-muted"
                                dir="ltr"
                            >
                                {{ office.nameEn }}
                            </p>
                            <p class="mt-3 text-body-sm text-ink-muted">
                                {{ office.about }}
                            </p>
                        </div>
                        <div
                            class="mt-4 flex items-center justify-between border-t border-sand-tint pt-3 text-body-sm"
                        >
                            <span class="text-ink-muted">{{
                                office.place
                            }}</span>
                            <span class="font-bold text-verified-green"
                                >معتمد</span
                            >
                        </div>
                    </article>
                </div>
            </section>

            <section
                class="border-t border-sand-tint bg-surface-container-lowest px-margin-mobile py-12 md:px-6 lg:px-margin"
            >
                <div class="mx-auto max-w-canvas">
                    <div class="mx-auto mb-10 max-w-2xl text-center">
                        <span
                            class="font-mono text-label-code-md font-bold text-survey-orange"
                            dir="ltr"
                        >
                            FIELD_PROTOCOL
                        </span>
                        <h2
                            class="mt-1.5 text-headline-md font-bold text-ink md:text-headline-lg"
                        >
                            كيف تعمل منصة مسّاح؟
                        </h2>
                    </div>
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <article
                            v-for="step in steps"
                            :key="step.n"
                            class="flex flex-col items-center rounded-md border border-sand-tint bg-sand/30 p-6 text-center"
                        >
                            <div
                                :class="step.tone"
                                class="mb-4 flex h-14 w-14 items-center justify-center rounded-full border-4 border-surface-container-lowest font-mono text-body-lg font-bold text-on-primary"
                            >
                                {{ step.n }}
                            </div>
                            <h3 class="mb-2 text-body-md font-bold text-ink">
                                {{ step.title }}
                            </h3>
                            <p
                                class="text-body-sm leading-relaxed text-ink-muted"
                            >
                                {{ step.body }}
                            </p>
                            <div
                                class="mt-4 rounded border border-sand-tint bg-surface-container-lowest px-2.5 py-1 font-mono text-label-code-sm text-survey-orange"
                                dir="ltr"
                            >
                                {{ step.code }}
                            </div>
                        </article>
                    </div>

                    <div
                        class="mt-12 flex flex-col items-center justify-between gap-4 rounded-md border-2 border-dashed border-sand-tint bg-sand-tint/70 p-6 sm:flex-row"
                    >
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-survey-orange text-on-primary"
                            >
                                <span
                                    class="material-symbols-outlined text-[26px]"
                                    >post_add</span
                                >
                            </div>
                            <div>
                                <h3 class="text-body-md font-bold text-ink">
                                    هل تملك جهازاً مساحياً ترغب ببيعه أو تأجيره؟
                                </h3>
                                <p class="mt-0.5 text-body-sm text-ink-muted">
                                    نشر الإعلان سيُفتح بعد اكتمال تسجيل الحساب
                                    ووحدة الإعلانات.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
