<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        processing?: boolean;
    }>(),
    {
        confirmLabel: 'تأكيد',
        cancelLabel: 'إلغاء',
        processing: false,
    },
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

const dialog = ref<HTMLElement | null>(null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        emit('cancel');
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', onKeydown);
            await nextTick();
            dialog.value?.focus();
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    },
);

onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-150"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-ink/40 p-space-md backdrop-blur-[2px]"
            @click.self="emit('cancel')"
        >
            <div
                ref="dialog"
                role="alertdialog"
                aria-modal="true"
                :aria-label="title"
                tabindex="-1"
                class="w-full max-w-[400px] rounded-md border-2 border-sand-tint bg-surface-container-lowest p-space-lg shadow-card-hover outline-none"
            >
                <div class="flex items-start gap-space-md">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-error-container text-error"
                    >
                        <span class="material-symbols-outlined text-[22px]"
                            >delete</span
                        >
                    </span>
                    <div class="space-y-1">
                        <h2 class="text-headline-sm font-semibold text-ink">
                            {{ title }}
                        </h2>
                        <p class="text-body-sm text-ink-muted">
                            {{ message }}
                        </p>
                    </div>
                </div>

                <div
                    class="mt-space-lg flex items-center justify-end gap-space-sm"
                >
                    <button
                        type="button"
                        class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                        :disabled="processing"
                        @click="emit('cancel')"
                    >
                        {{ cancelLabel }}
                    </button>
                    <button
                        type="button"
                        class="h-11 rounded bg-error px-5 text-body-sm font-semibold text-on-error transition-opacity hover:opacity-90 disabled:opacity-60"
                        :disabled="processing"
                        @click="emit('confirm')"
                    >
                        {{ confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
