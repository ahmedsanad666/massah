<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { SettingsMediaFile } from '@/types';

const props = defineProps<{
    id: string;
    label: string;
    hint: string;
    // Value for <input accept>, and the same list as real mime types for the client-side check.
    accept: string;
    mimes: string[];
    maxKb: number;
    current: SettingsMediaFile | null;
    error?: string;
}>();

// The newly picked file (sent to the server) and the "delete the saved file" flag.
const file = defineModel<File | null>({ required: true });
const remove = defineModel<boolean>('remove', { required: true });

const input = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);
const localError = ref<string | null>(null);

const shownUrl = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    return remove.value ? null : (props.current?.url ?? null);
});

const hasSomething = computed(() => shownUrl.value !== null);
const errorText = computed(() => localError.value ?? props.error ?? null);

function revokePreview(): void {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function onPick(event: Event): void {
    const target = event.target as HTMLInputElement;
    const picked = target.files?.[0] ?? null;
    target.value = '';

    if (!picked) {
        return;
    }

    // WHY: Same limits as the server. This only saves a round trip; the server still decides.
    if (!props.mimes.includes(picked.type)) {
        localError.value = 'صيغة الملف غير مدعومة.';

        return;
    }

    if (picked.size > props.maxKb * 1024) {
        localError.value = `حجم الملف يجب ألا يتجاوز ${formatLimit(props.maxKb)}.`;

        return;
    }

    localError.value = null;
    revokePreview();
    previewUrl.value = URL.createObjectURL(picked);
    file.value = picked;
    remove.value = false;
}

function onRemove(): void {
    localError.value = null;
    revokePreview();
    file.value = null;
    // Only ask the server to delete when there is a saved file to delete.
    remove.value = props.current !== null;
}

function undoRemove(): void {
    remove.value = false;
}

function formatLimit(kb: number): string {
    return kb >= 1024 ? `${kb / 1024} ميجابايت` : `${kb} كيلوبايت`;
}

// The page clears the form after a save, so drop the local preview too.
watch(file, (value) => {
    if (value === null) {
        revokePreview();
    }
});

onBeforeUnmount(revokePreview);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <span class="text-body-sm font-semibold text-ink">{{ label }}</span>

        <div
            class="relative flex h-40 items-center justify-center overflow-hidden rounded-md border-2 border-dashed bg-surface-container-low"
            :class="errorText ? 'border-error' : 'border-sand-tint'"
        >
            <img
                v-if="shownUrl"
                :src="shownUrl"
                :alt="label"
                class="max-h-full max-w-full object-contain p-4"
            />
            <div v-else class="flex flex-col items-center gap-1 text-ink-muted">
                <span class="material-symbols-outlined text-[32px]">image</span>
                <span class="text-body-sm">
                    {{
                        remove
                            ? 'سيتم حذف الملف عند الحفظ'
                            : 'لم يتم رفع ملف بعد'
                    }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                class="flex h-9 items-center gap-1.5 rounded-full bg-survey-orange px-4 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover"
                @click="input?.click()"
            >
                <span class="material-symbols-outlined text-[18px]">{{
                    hasSomething ? 'swap_horiz' : 'upload'
                }}</span>
                {{ hasSomething ? 'استبدال' : 'رفع ملف' }}
            </button>
            <button
                v-if="hasSomething"
                type="button"
                class="flex h-9 items-center gap-1.5 rounded-full border-[1.5px] border-sand-tint px-4 text-body-sm font-medium text-ink-muted transition-colors hover:bg-surface-container hover:text-error"
                @click="onRemove"
            >
                <span class="material-symbols-outlined text-[18px]"
                    >delete</span
                >
                حذف
            </button>
            <button
                v-else-if="remove"
                type="button"
                class="flex h-9 items-center gap-1.5 rounded-full border-[1.5px] border-sand-tint px-4 text-body-sm font-medium text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                @click="undoRemove"
            >
                <span class="material-symbols-outlined text-[18px]">undo</span>
                تراجع
            </button>
            <input
                :id="id"
                ref="input"
                type="file"
                class="sr-only"
                :accept="accept"
                @change="onPick"
            />
        </div>

        <p v-if="errorText" role="alert" class="text-body-sm text-error">
            {{ errorText }}
        </p>
        <p v-else class="text-body-sm text-ink-muted">{{ hint }}</p>
    </div>
</template>
