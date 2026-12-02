<script setup lang="ts">
import { ref } from 'vue';
import { PHOTO_ACCEPT, PHOTO_LIMIT, PHOTO_MAX_KB } from '@/lib/photoRules';

defineProps<{
    disabled?: boolean;
}>();

const emit = defineEmits<{
    files: [files: File[]];
}>();

const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);

function onPick(event: Event): void {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files ?? []);
    // Reset, so picking the same file twice in a row still fires a change.
    target.value = '';

    if (files.length > 0) {
        emit('files', files);
    }
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    const files = Array.from(event.dataTransfer?.files ?? []);

    // A photo tile being reordered carries no files, so it is ignored here.
    if (files.length > 0) {
        emit('files', files);
    }
}
</script>

<template>
    <div
        class="flex min-h-36 flex-col items-center justify-center gap-2 rounded-md border-2 border-dashed px-4 py-6 text-center transition-colors"
        :class="[
            dragging
                ? 'border-survey-orange bg-survey-orange/5'
                : 'border-sand-tint bg-surface-container-low',
            disabled ? 'opacity-60' : '',
        ]"
        @dragover.prevent="dragging = !disabled"
        @dragleave="dragging = false"
        @drop.prevent="disabled ? (dragging = false) : onDrop($event)"
    >
        <span
            class="material-symbols-outlined text-[32px] text-ink-muted"
            aria-hidden="true"
            >add_photo_alternate</span
        >
        <button
            type="button"
            class="flex h-9 items-center gap-1.5 rounded-full bg-survey-orange px-4 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="disabled"
            @click="input?.click()"
        >
            <span class="material-symbols-outlined text-[18px]">upload</span>
            اختيار صور
        </button>
        <p class="text-body-sm text-ink-muted">
            أو اسحب الصور وأفلتها هنا. JPG أو PNG أو WebP، حتى
            {{ PHOTO_MAX_KB / 1024 }} ميجابايت للصورة و{{ PHOTO_LIMIT }} صور كحد
            أقصى.
        </p>
        <input
            ref="input"
            type="file"
            class="sr-only"
            multiple
            :accept="PHOTO_ACCEPT"
            :disabled="disabled"
            tabindex="-1"
            aria-label="اختيار صور الإعلان"
            @change="onPick"
        />
    </div>
</template>
