<script setup lang="ts">
// One photo in the grid. Shared by the create picker (local files) and the edit manager (saved files),
// so both screens look and behave the same.
defineProps<{
    src: string;
    alt: string;
    index: number;
    total: number;
    // Reorder and delete are off while the server is busy.
    locked?: boolean;
    errorText?: string;
}>();

const emit = defineEmits<{
    move: [delta: -1 | 1];
    cover: [];
    remove: [];
    dragstart: [];
    drop: [];
}>();

function onDragStart(event: DragEvent): void {
    // Firefox only starts a drag when some data is set.
    event.dataTransfer?.setData('text/plain', '');

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
    }

    emit('dragstart');
}

const buttonClass =
    'flex h-8 w-8 items-center justify-center rounded-full bg-ink/75 text-white transition-colors hover:bg-ink focus-visible:bg-ink disabled:cursor-not-allowed disabled:opacity-40';
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div
            class="group relative aspect-4/3 overflow-hidden rounded-md border-[1.5px] bg-surface-container-low"
            :class="errorText ? 'border-error' : 'border-sand-tint'"
            :draggable="!locked && total > 1"
            @dragstart="onDragStart"
            @dragover.prevent
            @drop.prevent="emit('drop')"
        >
            <img
                :src="src"
                :alt="alt"
                class="h-full w-full object-cover"
                draggable="false"
            />

            <span
                v-if="index === 0"
                class="absolute start-2 top-2 flex items-center gap-1 rounded-full bg-survey-orange px-2.5 py-1 text-label-code-md text-white"
            >
                <span class="material-symbols-outlined text-[14px]">star</span>
                غلاف
            </span>

            <div
                class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-1 bg-linear-to-t from-ink/70 to-transparent p-2"
            >
                <div class="flex gap-1">
                    <!-- In an RTL page "earlier" is to the right, so the arrows are chosen to match. -->
                    <button
                        type="button"
                        :class="buttonClass"
                        :disabled="locked || index === 0"
                        aria-label="تقديم الصورة"
                        @click="emit('move', -1)"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >chevron_right</span
                        >
                    </button>
                    <button
                        type="button"
                        :class="buttonClass"
                        :disabled="locked || index === total - 1"
                        aria-label="تأخير الصورة"
                        @click="emit('move', 1)"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >chevron_left</span
                        >
                    </button>
                    <button
                        v-if="index !== 0"
                        type="button"
                        :class="buttonClass"
                        :disabled="locked"
                        aria-label="تعيين كصورة غلاف"
                        title="تعيين كصورة غلاف"
                        @click="emit('cover')"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >star</span
                        >
                    </button>
                </div>
                <button
                    type="button"
                    :class="[buttonClass, 'hover:bg-error']"
                    :disabled="locked"
                    aria-label="حذف الصورة"
                    @click="emit('remove')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >delete</span
                    >
                </button>
            </div>
        </div>
        <p v-if="errorText" role="alert" class="text-body-sm text-error">
            {{ errorText }}
        </p>
    </div>
</template>
