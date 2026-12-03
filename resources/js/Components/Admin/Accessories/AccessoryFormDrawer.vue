<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import AppSwitch from '@/Components/Shared/AppSwitch.vue';
import { toLatinDigits } from '@/lib/format';
import type { AccessoryFormData, AccessoryItem } from '@/types';

const props = defineProps<{
    open: boolean;
    // The accessory being edited, or null when adding.
    accessory: AccessoryItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<AccessoryFormData>({
    name_ar: '',
    name_en: '',
    sort_order: 0,
    is_active: true,
});

const isEditing = computed(() => props.accessory !== null);
const title = computed(() => (props.accessory ? 'تعديل الملحق' : 'إضافة ملحق'));

// WHY: One drawer serves add and edit, so the form is reset from props
// every time it opens instead of keeping stale values from the last use.
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            name_ar: props.accessory?.name_ar ?? '',
            name_en: props.accessory?.name_en ?? '',
            sort_order: props.accessory?.sort_order ?? 0,
            is_active: props.accessory?.is_active ?? true,
        });
        form.reset();
        form.clearErrors();
    },
);

// Keep digits only, and turn Arabic-Indic digits into Latin ones.
function onSortInput(event: Event): void {
    const digits = toLatinDigits((event.target as HTMLInputElement).value);
    form.sort_order = digits === '' ? 0 : Number(digits);
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    };

    if (props.accessory) {
        form.put(`/admin/accessories/${props.accessory.slug}`, options);

        return;
    }

    form.post('/admin/accessories', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="accessory-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <!-- Arabic name -->
            <div class="flex flex-col gap-1.5">
                <label for="accessory-name-ar" :class="labelClasses"
                    >الاسم بالعربية</label
                >
                <input
                    id="accessory-name-ar"
                    v-model="form.name_ar"
                    type="text"
                    placeholder="حامل ثلاثي"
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
                <label for="accessory-name-en" :class="labelClasses"
                    >الاسم بالإنجليزية</label
                >
                <input
                    id="accessory-name-en"
                    v-model="form.name_en"
                    type="text"
                    dir="ltr"
                    placeholder="Tripod"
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
                <!-- WHY: The slug is created once and never changes, so public URLs stay stable. -->
                <p
                    v-if="isEditing && accessory"
                    class="flex items-center gap-1.5 text-body-sm text-ink-muted"
                >
                    <span class="material-symbols-outlined text-[16px]"
                        >link</span
                    >
                    <span class="font-mono text-label-code-md" dir="ltr"
                        >/{{ accessory.slug }}</span
                    >
                </p>
            </div>

            <!-- Sort order -->
            <div class="flex flex-col gap-1.5">
                <label for="accessory-sort" :class="labelClasses"
                    >الترتيب</label
                >
                <input
                    id="accessory-sort"
                    :value="form.sort_order"
                    type="text"
                    inputmode="numeric"
                    maxlength="5"
                    autocomplete="off"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.sort_order
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                    @input="onSortInput"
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
                        الملحق المعطّل لا يظهر في نموذج الإعلان
                    </span>
                </div>
                <AppSwitch v-model="form.is_active" label="تفعيل الملحق" />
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
                form="accessory-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
