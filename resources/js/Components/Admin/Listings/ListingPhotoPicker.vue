<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ListingPhotoDropzone from '@/Components/Admin/Listings/ListingPhotoDropzone.vue';
import ListingPhotoTile from '@/Components/Admin/Listings/ListingPhotoTile.vue';
import { limitMessage, PHOTO_LIMIT, photoProblem } from '@/lib/photoRules';
import type { StagedPhoto } from '@/types';

// MODULE: Listings (frontend) | Create page only.
// WHY: The listing does not exist yet, so photos wait in the browser and are sent with the form.
defineProps<{
    // Server errors for the photos field: `photos` or `photos.2` (the index of the rejected file).
    errors: Record<string, string>;
}>();

const model = defineModel<File[]>({ required: true });

const items = ref<StagedPhoto[]>([]);
const problems = ref<string[]>([]);
const dragFrom = ref<number | null>(null);
let nextId = 0;

const count = computed(() => items.value.length);

function sync(): void {
    model.value = items.value.map((item) => item.file);
}

function addFiles(files: File[]): void {
    problems.value = [];

    const slots = Math.max(PHOTO_LIMIT - items.value.length, 0);

    if (files.length > slots) {
        problems.value.push(limitMessage(slots));
    }

    for (const file of files.slice(0, slots)) {
        const problem = photoProblem(file);

        if (problem) {
            problems.value.push(`${file.name}: ${problem}`);
            continue;
        }

        items.value.push({
            id: `staged-${nextId++}`,
            file,
            previewUrl: URL.createObjectURL(file),
        });
    }

    sync();
}

function removeAt(index: number): void {
    const [removed] = items.value.splice(index, 1);

    if (removed) {
        URL.revokeObjectURL(removed.previewUrl);
    }

    problems.value = [];
    sync();
}

function moveTo(from: number, to: number): void {
    if (from === to || to < 0 || to >= items.value.length) {
        return;
    }

    const [moved] = items.value.splice(from, 1);
    items.value.splice(to, 0, moved);
    sync();
}

function onDrop(to: number): void {
    if (dragFrom.value !== null) {
        moveTo(dragFrom.value, to);
    }

    dragFrom.value = null;
}

function revokeAll(): void {
    for (const item of items.value) {
        URL.revokeObjectURL(item.previewUrl);
    }
}

// The page may reset the form; drop the previews too.
watch(model, (files) => {
    if (files.length === 0 && items.value.length > 0) {
        revokeAll();
        items.value = [];
    }
});

onBeforeUnmount(revokeAll);
</script>

<template>
    <div class="flex flex-col gap-space-md">
        <div class="flex items-center justify-between text-body-sm">
            <span class="font-semibold text-ink">الصور المختارة</span>
            <span class="font-mono text-label-code-md text-ink-muted" dir="ltr"
                >{{ count }}/{{ PHOTO_LIMIT }}</span
            >
        </div>

        <ul
            v-if="items.length > 0"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
        >
            <li v-for="(item, index) in items" :key="item.id">
                <ListingPhotoTile
                    :src="item.previewUrl"
                    :alt="item.file.name"
                    :index="index"
                    :total="items.length"
                    :error-text="errors[`photos.${index}`]"
                    @move="moveTo(index, index + $event)"
                    @cover="moveTo(index, 0)"
                    @remove="removeAt(index)"
                    @dragstart="dragFrom = index"
                    @drop="onDrop(index)"
                />
            </li>
        </ul>

        <ListingPhotoDropzone
            :disabled="count >= PHOTO_LIMIT"
            @files="addFiles"
        />

        <ul v-if="problems.length > 0" class="space-y-1" role="alert">
            <li
                v-for="problem in problems"
                :key="problem"
                class="text-body-sm text-error"
            >
                {{ problem }}
            </li>
        </ul>
        <p v-if="errors.photos" role="alert" class="text-body-sm text-error">
            {{ errors.photos }}
        </p>
    </div>
</template>
