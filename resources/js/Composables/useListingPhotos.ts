import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { limitMessage, PHOTO_LIMIT, photoProblem } from '@/lib/photoRules';
import type { ListingPhoto, UploadingPhoto } from '@/types';

// MODULE: Listings (frontend) | Edit page photo manager logic.
// WHY: Every operation goes to the server straight away (the listing already exists),
// and the page props stay the single source of truth for what is saved.
export function useListingPhotos(
    publicId: Ref<string>,
    saved: Ref<ListingPhoto[]>,
) {
    const base = computed(() => `/admin/listings/${publicId.value}/photos`);

    // Local copy of the saved photos, so a reorder looks instant before the server answers.
    const photos = ref<ListingPhoto[]>([...saved.value]);
    const uploads = ref<UploadingPhoto[]>([]);
    const notice = ref<string | null>(null);
    const busy = ref(false);
    let nextId = 0;
    let running = false;

    watch(saved, (value) => {
        photos.value = [...value];
    });

    const pending = computed(
        () => uploads.value.filter((upload) => upload.error === null).length,
    );
    // Reorder and delete are blocked while uploading: a new Inertia visit would cancel the running upload.
    const locked = computed(() => busy.value || pending.value > 0);
    const slotsLeft = computed(
        () => PHOTO_LIMIT - photos.value.length - pending.value,
    );

    function patch(id: string, changes: Partial<UploadingPhoto>): void {
        const entry = uploads.value.find((upload) => upload.id === id);

        if (entry) {
            Object.assign(entry, changes);
        }
    }

    function dismiss(id: string): void {
        const entry = uploads.value.find((upload) => upload.id === id);

        if (entry) {
            URL.revokeObjectURL(entry.previewUrl);
        }

        uploads.value = uploads.value.filter((upload) => upload.id !== id);
    }

    function firstError(errors: Record<string, string>): string {
        return Object.values(errors)[0] ?? 'تعذّر تنفيذ العملية.';
    }

    // WHY: One file per request gives per-file progress and a per-file error, and keeps every
    // request far below PHP's post_max_size and max_file_uploads limits.
    function send(id: string, file: File): Promise<void> {
        return new Promise((resolve) => {
            router.post(
                base.value,
                { photos: [file] },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    preserveState: true,
                    only: ['listing'],
                    onProgress: (event) =>
                        patch(id, { progress: event?.percentage ?? 0 }),
                    onSuccess: () => dismiss(id),
                    onError: (errors) =>
                        patch(id, { error: firstError(errors) }),
                    onFinish: () => resolve(),
                },
            );
        });
    }

    const queue: { id: string; file: File }[] = [];

    async function drain(): Promise<void> {
        if (running) {
            return;
        }

        running = true;

        for (let item = queue.shift(); item; item = queue.shift()) {
            await send(item.id, item.file);
        }

        running = false;
    }

    function addFiles(files: File[]): void {
        notice.value = null;

        const allowed = Math.max(slotsLeft.value, 0);

        if (files.length > allowed) {
            notice.value = limitMessage(allowed);
        }

        for (const file of files.slice(0, allowed)) {
            const id = `upload-${nextId++}`;
            const problem = photoProblem(file);

            uploads.value.push({
                id,
                name: file.name,
                previewUrl: URL.createObjectURL(file),
                progress: 0,
                error: problem,
            });

            if (problem === null) {
                queue.push({ id, file });
            }
        }

        void drain();
    }

    function saveOrder(): void {
        busy.value = true;
        router.put(
            `${base.value}/order`,
            { order: photos.value.map((photo) => photo.uuid) },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['listing'],
                onError: (errors) => {
                    notice.value = firstError(errors);
                    photos.value = [...saved.value];
                },
                onFinish: () => {
                    busy.value = false;
                },
            },
        );
    }

    function moveTo(from: number, to: number): void {
        if (
            locked.value ||
            from === to ||
            to < 0 ||
            to >= photos.value.length
        ) {
            return;
        }

        notice.value = null;

        const next = [...photos.value];
        const [moved] = next.splice(from, 1);
        next.splice(to, 0, moved);
        photos.value = next;
        saveOrder();
    }

    function remove(uuid: string, onDone: () => void): void {
        busy.value = true;
        notice.value = null;
        router.delete(`${base.value}/${uuid}`, {
            preserveScroll: true,
            preserveState: true,
            only: ['listing'],
            onError: (errors) => {
                notice.value = firstError(errors);
            },
            onFinish: () => {
                busy.value = false;
                onDone();
            },
        });
    }

    onBeforeUnmount(() => {
        for (const upload of uploads.value) {
            URL.revokeObjectURL(upload.previewUrl);
        }
    });

    return {
        photos,
        uploads,
        notice,
        busy,
        locked,
        pending,
        slotsLeft,
        addFiles,
        dismiss,
        moveTo,
        remove,
    };
}
