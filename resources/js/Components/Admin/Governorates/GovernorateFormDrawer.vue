<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import AppSwitch from '@/Components/Shared/AppSwitch.vue';
import type { GovernorateFormData, GovernorateItem } from '@/types';

const props = defineProps<{
    open: boolean;
    governorate: GovernorateItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<GovernorateFormData>({
    name_ar: '',
    name_en: '',
    is_active: true,
});

// WHY: The drawer only edits, so it is filled from the row each time it opens.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen || props.governorate === null) {
            return;
        }

        form.defaults({
            name_ar: props.governorate.name_ar,
            name_en: props.governorate.name_en,
            is_active: props.governorate.is_active,
        });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    if (props.governorate === null) {
        return;
    }

    form.put(`/admin/governorates/${props.governorate.slug}`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" title="تعديل المحافظة" @close="emit('close')">
        <form
            id="governorate-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <div class="flex flex-col gap-1.5">
                <label for="governorate-name-ar" :class="labelClasses">
                    الاسم بالعربية
                </label>
                <input
                    id="governorate-name-ar"
                    v-model="form.name_ar"
                    type="text"
                    :class="[
                        inputClasses,
                        form.errors.name_ar
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name_ar"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name_ar }}
                </p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="governorate-name-en" :class="labelClasses">
                    الاسم بالإنجليزية
                </label>
                <input
                    id="governorate-name-en"
                    v-model="form.name_en"
                    type="text"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.name_en
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name_en"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name_en }}
                </p>
                <!-- WHY: The slug is the seeder key and never changes, so the list stays the official 27. -->
                <p
                    v-if="governorate"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ governorate.slug }}</span
                    >
                </p>
            </div>

            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّلة</span>
                    <span class="text-body-sm text-ink-muted">
                        المحافظة المعطّلة لا تظهر في قوائم الاختيار
                    </span>
                </div>
                <AppSwitch v-model="form.is_active" label="تفعيل المحافظة" />
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                @click="emit('close')"
            >
                إلغاء
            </button>
            <button
                type="submit"
                form="governorate-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing || governorate === null"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
