<script setup lang="ts">
import { computed, ref, toRef } from 'vue';
import ListingPhotoDropzone from '@/Components/Admin/Listings/ListingPhotoDropzone.vue';
import ListingPhotoTile from '@/Components/Admin/Listings/ListingPhotoTile.vue';
import AppConfirmDialog from '@/Components/Shared/AppConfirmDialog.vue';
import SettingsSection from '@/Components/Admin/Settings/SettingsSection.vue';
import { useListingPhotos } from '@/Composables/useListingPhotos';
import { PHOTO_LIMIT } from '@/lib/photoRules';
import type { ListingPhoto } from '@/types';

// MODULE: Listings (frontend) | Edit page only.
// WHY: The listing already exists, so each action (upload, reorder, delete) is saved immediately
// and does not wait for the main "save" button.
const props = defineProps<{
    publicId: string;
    photos: ListingPhoto[];
}>();

const {
    photos,
    uploads,
    notice,
    busy,
    locked,
    slotsLeft,
    addFiles,
    dismiss,
    moveTo,
    remove,
} = useListingPhotos(toRef(props, 'publicId'), toRef(props, 'photos'));

const dragFrom = ref<number | null>(null);
const deleteTarget = ref<ListingPhoto | null>(null);
const count = computed(() => photos.value.length);

function onDrop(to: number): void {
    if (dragFrom.value !== null) {
        moveTo(dragFrom.value, to);
    }

    dragFrom.value = null;
}

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    remove(deleteTarget.value.uuid, () => {
        deleteTarget.value = null;
    });
}
</script>

<template>
    <SettingsSection
        title="الصور"
        description="تُحفظ التغييرات هنا فوراً. الصورة الأولى هي صورة الغلاف."
    >
        <div class="flex items-center justify-between text-body-sm">
            <span class="font-semibold text-ink">صور الإعلان</span>
            <span class="font-mono text-label-code-md text-ink-muted" dir="ltr"
                >{{ count }}/{{ PHOTO_LIMIT }}</span
            >
        </div>

        <ul
            v-if="photos.length > 0 || uploads.length > 0"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
        >
            <li v-for="(photo, index) in photos" :key="photo.uuid">
                <ListingPhotoTile
                    :src="photo.url"
                    :alt="photo.name"
                    :index="index"
                    :total="photos.length"
                    :locked="locked"
                    @move="moveTo(index, index + $event)"
                    @cover="moveTo(index, 0)"
                    @remove="deleteTarget = photo"
                    @dragstart="dragFrom = index"
                    @drop="onDrop(index)"
                />
            </li>

            <!-- Files on their way to the server -->
            <li v-for="upload in uploads" :key="upload.id">
                <div class="flex flex-col gap-1.5">
                    <div
                        class="relative aspect-4/3 overflow-hidden rounded-md border-[1.5px] bg-surface-container-low"
                        :class="
                            upload.error ? 'border-error' : 'border-sand-tint'
                        "
                    >
                        <img
                            :src="upload.previewUrl"
                            :alt="upload.name"
                            class="h-full w-full object-cover"
                            :class="upload.error ? 'opacity-40' : 'opacity-60'"
                        />
                        <div
                            v-if="!upload.error"
                            class="absolute inset-x-3 bottom-3"
                        >
                            <!-- WHY: A native <progress> takes the value as an attribute, so no inline style is needed. -->
                            <progress
                                class="h-1.5 w-full appearance-none overflow-hidden rounded-full [&::-moz-progress-bar]:bg-survey-orange [&::-webkit-progress-bar]:bg-white/70 [&::-webkit-progress-value]:bg-survey-orange"
                                max="100"
                                :value="upload.progress"
                                :aria-label="`رفع ${upload.name}`"
                            />
                        </div>
                        <button
                            v-else
                            type="button"
                            class="absolute end-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-ink/75 text-white transition-colors hover:bg-ink"
                            aria-label="إخفاء رسالة الخطأ"
                            @click="dismiss(upload.id)"
                        >
                            <span class="material-symbols-outlined text-[18px]"
                                >close</span
                            >
                        </button>
                    </div>
                    <p
                        v-if="upload.error"
                        role="alert"
                        class="text-body-sm text-error"
                    >
                        {{ upload.name }}: {{ upload.error }}
                    </p>
                    <p v-else class="truncate text-body-sm text-ink-muted">
                        جارٍ رفع {{ upload.name }}...
                    </p>
                </div>
            </li>
        </ul>

        <ListingPhotoDropzone :disabled="slotsLeft <= 0" @files="addFiles" />

        <p v-if="notice" role="alert" class="text-body-sm text-error">
            {{ notice }}
        </p>

        <AppConfirmDialog
            :open="deleteTarget !== null"
            title="حذف الصورة"
            message="سيتم حذف هذه الصورة من الإعلان نهائياً."
            confirm-label="حذف"
            :processing="busy"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </SettingsSection>
</template>
