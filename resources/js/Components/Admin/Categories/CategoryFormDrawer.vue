<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import CategoryIconPicker from '@/Components/Admin/Categories/CategoryIconPicker.vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import type {
    CategoryFormData,
    CategoryNode,
    CategoryParentOption,
} from '@/types';

const props = defineProps<{
    open: boolean;
    // The category being edited, or null when adding.
    category: CategoryNode | null;
    // Preselected parent when adding a sub-category from a row.
    presetParentId: number | null;
    icons: string[];
    parentOptions: CategoryParentOption[];
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<CategoryFormData>({
    name_ar: '',
    name_en: '',
    parent_id: null,
    sort_order: 0,
    is_active: true,
    icon: '',
});

const isEditing = computed(() => props.category !== null);

const title = computed(() => {
    if (props.category) {
        return 'تعديل التصنيف';
    }

    return props.presetParentId === null ? 'إضافة تصنيف' : 'إضافة تصنيف فرعي';
});

// WHY: One drawer serves add, add-child and edit, so the form is reset from
// props every time it opens instead of keeping stale values from the last use.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            name_ar: props.category?.name_ar ?? '',
            name_en: props.category?.name_en ?? '',
            parent_id: props.category
                ? props.category.parent_id
                : props.presetParentId,
            sort_order: props.category?.sort_order ?? 0,
            is_active: props.category?.is_active ?? true,
            icon: props.category?.icon ?? props.icons[0] ?? '',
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

    if (props.category) {
        form.put(`/admin/categories/${props.category.slug}`, options);

        return;
    }

    form.post('/admin/categories', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="category-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- Icon -->
            <div class="flex flex-col gap-1.5">
                <span :class="labelClasses">الأيقونة</span>
                <CategoryIconPicker
                    v-model="form.icon"
                    :icons="icons"
                    :invalid="!!form.errors.icon"
                />
                <p
                    v-if="form.errors.icon"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.icon }}
                </p>
            </div>

            <!-- Arabic name -->
            <div class="flex flex-col gap-1.5">
                <label for="category-name-ar" :class="labelClasses">
                    الاسم بالعربية
                </label>
                <input
                    id="category-name-ar"
                    v-model="form.name_ar"
                    type="text"
                    placeholder="أجهزة المساحة"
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

            <!-- English name -->
            <div class="flex flex-col gap-1.5">
                <label for="category-name-en" :class="labelClasses">
                    الاسم بالإنجليزية
                </label>
                <input
                    id="category-name-en"
                    v-model="form.name_en"
                    type="text"
                    dir="ltr"
                    placeholder="Survey Instruments"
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
                <!-- WHY: The slug is created once from this English name and never changes, so public URLs stay stable. -->
                <p
                    v-if="isEditing && category"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ category.slug }}</span
                    >
                </p>
            </div>

            <!-- Parent -->
            <div class="flex flex-col gap-1.5">
                <label for="category-parent" :class="labelClasses">
                    التصنيف الأب
                </label>
                <select
                    id="category-parent"
                    v-model="form.parent_id"
                    :class="[
                        inputClasses,
                        'cursor-pointer',
                        form.errors.parent_id
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                >
                    <option :value="null">بدون (تصنيف رئيسي)</option>
                    <option
                        v-for="option in parentOptions"
                        :key="option.id"
                        :value="option.id"
                    >
                        {{ '— '.repeat(option.depth) }}{{ option.label }}
                    </option>
                </select>
                <p
                    v-if="form.errors.parent_id"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.parent_id }}
                </p>
            </div>

            <!-- Sort order -->
            <div class="flex flex-col gap-1.5">
                <label for="category-sort" :class="labelClasses">الترتيب</label>
                <input
                    id="category-sort"
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.sort_order
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.sort_order"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.sort_order }}
                </p>
            </div>

            <!-- Active switch -->
            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّل</span>
                    <span class="text-body-sm text-ink-muted">
                        التصنيف المعطّل لا يظهر للزوار
                    </span>
                </div>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="form.is_active"
                    aria-label="تفعيل التصنيف"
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
                form="category-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
