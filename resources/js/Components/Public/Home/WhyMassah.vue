<script setup lang="ts">
import SectionHeader from '@/Components/Shared/SectionHeader.vue';

const signals = [
    {
        icon: 'target',
        title: 'متخصصة في المساحة',
        body: 'مش سوق عام — مسّاح منصة مبنية خصيصاً لمجتمع المساحة المصري.',
    },
    {
        icon: 'money_off',
        title: 'مجانية بالكامل',
        body: 'لا عمولات ولا رسوم نشر. انشر وتصفح بدون أي تكاليف.',
    },
    {
        icon: 'forum',
        title: 'تواصل مباشر',
        body: 'تواصل مباشر عبر واتساب مع صاحب الجهاز. بدون وسطاء.',
    },
    {
        icon: 'verified',
        title: 'مكاتب معتمدة',
        body: 'شركات ومكاتب هندسية معتمدة من إدارة مسّاح.',
    },
    {
        icon: 'map',
        title: 'تغطية كل مصر',
        body: 'كل المحافظات المصرية — من القاهرة للأقصر لأسوان.',
    },
    {
        icon: 'search',
        title: 'بيانات تفصيلية',
        body: 'ماركة وموديل وحالة وسنة الصنع ومعايرة وملحقات — كل التفاصيل.',
    },
];
</script>

<template>
    <section
        class="bg-surface-container-low px-margin-mobile py-14 md:px-6 lg:px-margin"
    >
        <div class="mx-auto max-w-canvas">
            <SectionHeader class="mb-8">لماذا مسّاح؟</SectionHeader>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="item in signals"
                    :key="item.title"
                    class="rounded-md border-[1.5px] border-outline-variant bg-surface-container-lowest p-8 transition-shadow hover:shadow-card-hover"
                >
                    <span
                        class="material-symbols-outlined text-[32px] text-survey-orange"
                        >{{ item.icon }}</span
                    >
                    <h3 class="mt-3 text-body-lg font-bold text-on-surface">
                        {{ item.title }}
                    </h3>
                    <p
                        class="mt-2 text-body-sm leading-relaxed text-on-surface-variant"
                    >
                        {{ item.body }}
                    </p>
                </article>
            </div>
        </div>
    </section>
</template>
