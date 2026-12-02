<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import type { BrandFormData, BrandItem } from '@/types';

const props = defineProps<{
    open: boolean;
    // The brand being edited, or null when adding.
    brand: BrandItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<BrandFormData>({
    name: '',
    is_active: true,
});

const isEditing = computed(() => props.brand !== null);
const title = computed(() => (props.brand ? 'تعديل الماركة' : 'إضافة ماركة'));

// WHY: One drawer serves add and edit, so the form is reset from props
// every time it opens instead of keeping stale values from the last use.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            name: props.brand?.name ?? '',
            is_active: props.brand?.is_active ?? true,
        });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    };

    if (props.brand) {
        form.put(`/admin/brands/${props.brand.slug}`, options);

        return;
    }

    form.post('/admin/brands', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="brand-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- Name -->
            <div class="flex flex-col gap-1.5">
                <label for="brand-name" :class="labelClasses">
                    اسم الماركة
                </label>
                <input
                    id="brand-name"
                    v-model="form.name"
                    type="text"
                    placeholder="Leica Geosystems"
                    :class="[
                        inputClasses,
                        form.errors.name ? 'border-error' : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name }}
                </p>
                <!-- WHY: The slug is created once from the name and never changes, so public URLs stay stable. -->
                <p
                    v-if="isEditing && brand"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ brand.slug }}</span
                    >
                </p>
            </div>

            <!-- Active switch -->
            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّلة</span>
                    <span class="text-body-sm text-ink-muted">
                        الماركة المعطّلة لا تظهر للزوار
                    </span>
                </div>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="form.is_active"
                    aria-label="تفعيل الماركة"
                    class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
                    :class="
                        form.is_active
                            ? 'bg-survey-orange'
                            : 'bg-outline-variant'
                    "
                    @click="form.is_active = !form.is_active"
                >
                    <span
                        class="absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-surface-container-lowest shadow-xs transition-transform"
                        :class="
                            form.is_active
                                ? 'ltr:translate-x-5 rtl:-translate-x-5'
                                : ''
                        "
                    />
                </button>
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
                form="brand-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
