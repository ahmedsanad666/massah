<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { statusDescriptions, statusLabels } from '@/lib/listingLabels';
import type { ListingItem, ListingStatus } from '@/types';

const props = defineProps<{
    open: boolean;
    listing: ListingItem | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

type StatusForm = {
    status: ListingStatus;
    moderation_note: string;
};

const form = useForm<StatusForm>({
    status: 'active',
    moderation_note: '',
});

const choices: { value: ListingStatus; icon: string }[] = [
    { value: 'active', icon: 'check_circle' },
    { value: 'closed', icon: 'lock' },
    { value: 'hidden', icon: 'visibility_off' },
];

const needsNote = computed(() => form.status === 'hidden');
const dialog = ref<HTMLElement | null>(null);

// WHY: One dialog serves every row, so the form is reset from the selected listing each time it opens.
watch(
    () => props.open,
    async (isOpen) => {
        if (!isOpen) {
            window.removeEventListener('keydown', onKeydown);

            return;
        }

        form.defaults({
            status: props.listing?.status ?? 'active',
            moderation_note: props.listing?.moderation_note ?? '',
        });
        form.reset();
        form.clearErrors();

        window.addEventListener('keydown', onKeydown);
        await nextTick();
        dialog.value?.focus();
    },
);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        emit('close');
    }
}

onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

function submit(): void {
    if (!props.listing) {
        return;
    }

    // The note only matters for hidden listings; the server clears it when the listing goes live again.
    form.transform((data) => ({
        status: data.status,
        moderation_note:
            data.status === 'hidden' ? data.moderation_note.trim() : null,
    })).patch(`/admin/listings/${props.listing.public_id}/status`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}

const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-150"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open && listing"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-ink/40 p-space-md backdrop-blur-[2px]"
            @click.self="emit('close')"
        >
            <form
                ref="dialog"
                role="dialog"
                aria-modal="true"
                aria-label="تغيير حالة الإعلان"
                tabindex="-1"
                novalidate
                class="w-full max-w-[460px] rounded-md border-2 border-sand-tint bg-surface-container-lowest p-space-lg shadow-card-hover outline-none"
                @submit.prevent="submit"
            >
                <div class="space-y-1">
                    <h2 class="text-headline-sm font-semibold text-ink">
                        تغيير حالة الإعلان
                    </h2>
                    <p class="line-clamp-2 text-body-sm text-ink-muted">
                        {{ listing.title }}
                    </p>
                </div>

                <fieldset class="mt-space-md flex flex-col gap-2">
                    <legend class="sr-only">الحالة</legend>
                    <label
                        v-for="choice in choices"
                        :key="choice.value"
                        class="flex cursor-pointer items-start gap-3 rounded-md border-[1.5px] p-3 transition-colors"
                        :class="
                            form.status === choice.value
                                ? 'border-survey-orange bg-survey-orange-soft'
                                : 'border-sand-tint bg-surface hover:bg-surface-container-low'
                        "
                    >
                        <input
                            v-model="form.status"
                            type="radio"
                            name="listing-status"
                            :value="choice.value"
                            class="sr-only"
                        />
                        <span
                            class="material-symbols-outlined mt-0.5 text-[20px]"
                            :class="
                                form.status === choice.value
                                    ? 'text-survey-orange'
                                    : 'text-ink-muted'
                            "
                            aria-hidden="true"
                            >{{ choice.icon }}</span
                        >
                        <span class="space-y-0.5">
                            <span
                                class="block text-body-md font-semibold text-ink"
                                >{{ statusLabels[choice.value] }}</span
                            >
                            <span class="block text-body-sm text-ink-muted">{{
                                statusDescriptions[choice.value]
                            }}</span>
                        </span>
                    </label>
                </fieldset>
                <p
                    v-if="form.errors.status"
                    class="mt-1.5 text-body-sm text-error"
                    role="alert"
                >
                    {{ form.errors.status }}
                </p>

                <div v-if="needsNote" class="mt-space-md flex flex-col gap-1.5">
                    <label for="moderation-note" :class="labelClasses"
                        >سبب الإخفاء</label
                    >
                    <textarea
                        id="moderation-note"
                        v-model="form.moderation_note"
                        rows="3"
                        maxlength="1000"
                        placeholder="اكتب سبب إخفاء الإعلان..."
                        class="w-full resize-y rounded border-[1.5px] bg-surface-container-low px-3.5 py-3 text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none"
                        :class="
                            form.errors.moderation_note
                                ? 'border-error'
                                : 'border-sand-tint'
                        "
                    />
                    <p
                        v-if="form.errors.moderation_note"
                        class="text-body-sm text-error"
                        role="alert"
                    >
                        {{ form.errors.moderation_note }}
                    </p>
                </div>

                <div
                    class="mt-space-lg flex items-center justify-end gap-space-sm"
                >
                    <button
                        type="button"
                        class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                        :disabled="form.processing"
                        @click="emit('close')"
                    >
                        إلغاء
                    </button>
                    <button
                        type="submit"
                        class="h-11 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        حفظ الحالة
                    </button>
                </div>
            </form>
        </div>
    </Transition>
</template>
