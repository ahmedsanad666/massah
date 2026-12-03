<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import AppSwitch from '@/Components/Shared/AppSwitch.vue';
import type {
    EquipmentModelFormData,
    EquipmentModelItem,
    EquipmentModelOptions,
} from '@/types';

const props = defineProps<{
    open: boolean;
    options: EquipmentModelOptions;
    // The model being edited, or null when adding.
    model: EquipmentModelItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<EquipmentModelFormData>({
    brand_id: '',
    category_id: '',
    name: '',
    is_active: true,
});

const isEditing = computed(() => props.model !== null);
const title = computed(() => (props.model ? 'تعديل الموديل' : 'إضافة موديل'));

// WHY: One drawer serves add and edit, so the form is reset from props
// every time it opens instead of keeping stale values from the last use.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            brand_id: props.model?.brand_id ?? '',
            category_id: props.model?.category_id ?? '',
            name: props.model?.name ?? '',
            is_active: props.model?.is_active ?? true,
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

    if (props.model) {
        form.put(`/admin/models/${props.model.slug}`, options);

        return;
    }

    form.post('/admin/models', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="model-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- Brand -->
            <div class="flex flex-col gap-1.5">
                <label for="model-brand" :class="labelClasses">الماركة</label>
                <select
                    id="model-brand"
                    v-model="form.brand_id"
                    :class="[
                        inputClasses,
                        'cursor-pointer',
                        form.errors.brand_id
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                >
                    <option value="" disabled>اختر الماركة</option>
                    <option
                        v-for="brand in options.brands"
                        :key="brand.id"
                        :value="brand.id"
                    >
                        {{ brand.name }}
                    </option>
                </select>
                <p
                    v-if="form.errors.brand_id"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.brand_id }}
                </p>
            </div>

            <!-- Category -->
            <div class="flex flex-col gap-1.5">
                <label for="model-category" :class="labelClasses"
                    >التصنيف</label
                >
                <select
                    id="model-category"
                    v-model="form.category_id"
                    :class="[
                        inputClasses,
                        'cursor-pointer',
                        form.errors.category_id
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                >
                    <option value="" disabled>اختر التصنيف</option>
                    <option
                        v-for="category in options.categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ '— '.repeat(category.depth) }}{{ category.label }}
                    </option>
                </select>
                <p
                    v-if="form.errors.category_id"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.category_id }}
                </p>
            </div>

            <!-- Name -->
            <div class="flex flex-col gap-1.5">
                <label for="model-name" :class="labelClasses">
                    اسم الموديل
                </label>
                <input
                    id="model-name"
                    v-model="form.name"
                    type="text"
                    dir="ltr"
                    placeholder="TS07"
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
                <!-- WHY: The slug is created once and never changes, so public URLs stay stable. -->
                <p
                    v-if="isEditing && model"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ model.slug }}</span
                    >
                </p>
            </div>

            <!-- Active switch -->
            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّل</span>
                    <span class="text-body-sm text-ink-muted">
                        الموديل المعطّل لا يظهر في نموذج الإعلان
                    </span>
                </div>
                <AppSwitch v-model="form.is_active" label="تفعيل الموديل" />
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
                form="model-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
