<script setup lang="ts">
const steps = [
    {
        n: '01',
        title: 'سجّل حسابك مجاناً',
        code: 'ACCOUNT_SETUP',
        body: 'أنشئ حسابك كمهندس أو شركة في ثوانٍ. أضف بياناتك وابدأ نشر إعلاناتك أو تصفح السوق.',
    },
    {
        n: '02',
        title: 'تصفح وابحث عن جهازك',
        code: 'QUERY_SURVEY_BASE',
        body: 'ابحث بين الأجهزة المعروضة للبيع أو الإيجار بالموديل أو المحافظة أو الحالة. أو انشر طلبك بمواصفاتك أنت.',
    },
    {
        n: '03',
        title: 'تواصل مباشرة بدون وسيط',
        code: 'DIRECT_WHATSAPP_LINK',
        body: 'تواصل عبر واتساب مع المهندس أو المكتب. المنصة لا تتدخل — تفاوض على السعر ونظام الاستلام مباشرة.',
    },
    {
        n: '04',
        title: 'افحص وعاين واستلم',
        code: 'CALIBRATION_CHECK',
        body: 'عاين الجهاز، راجع شهادة المعايرة والرقم المسلسل والملحقات، واتفق على حالة الاستلام ميدانياً.',
    },
];
</script>

<template>
    <section class="bg-surface px-margin-mobile py-12 md:px-6 lg:px-margin">
        <div class="mx-auto max-w-canvas">
            <div class="mx-auto mb-10 max-w-2xl text-center">
                <span class="text-headline-sm text-primary">◆</span>
                <h2
                    class="mt-1.5 text-headline-md font-bold text-ink md:text-headline-lg"
                >
                    كيف تعمل منصة مسّاح؟
                </h2>
                <span
                    class="mt-1 inline-block font-mono text-label-code-md font-bold text-survey-orange"
                    dir="ltr"
                >
                    FIELD_PROTOCOL
                </span>
            </div>
            <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-4">
                <article
                    v-for="step in steps"
                    :key="step.n"
                    class="flex flex-col items-center rounded-md border-[1.5px] border-outline-variant bg-surface-container-lowest p-6 text-center"
                >
                    <div
                        class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-survey-orange font-mono text-body-lg font-bold text-on-primary"
                    >
                        {{ step.n }}
                    </div>
                    <h3 class="mb-2 text-body-lg font-bold text-on-surface">
                        {{ step.title }}
                    </h3>
                    <p
                        class="font-mono text-label-code-md font-bold text-survey-orange"
                        dir="ltr"
                    >
                        {{ step.code }}
                    </p>
                    <p
                        class="mt-3 text-body-sm leading-relaxed text-on-surface-variant"
                    >
                        {{ step.body }}
                    </p>
                </article>
            </div>
        </div>
    </section>
</template>
