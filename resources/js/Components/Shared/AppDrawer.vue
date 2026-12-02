<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    title: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

const panel = ref<HTMLElement | null>(null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        emit('close');
    }
}

// WHY: Listening only while the drawer is open keeps Escape free for the rest of the page.
watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', onKeydown);
            document.body.style.overflow = 'hidden';
            await nextTick();
            panel.value?.focus();
        } else {
            window.removeEventListener('keydown', onKeydown);
            document.body.style.overflow = '';
        }
    },
);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-200"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-150"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open"
            class="fixed inset-0 z-[60] bg-ink/40 backdrop-blur-[2px]"
            @click="emit('close')"
        />
    </Transition>

    <!-- The panel sits on the end edge: the left side in RTL, clear of the admin sidebar. -->
    <Transition
        enter-active-class="transition-transform duration-200 ease-out"
        enter-from-class="ltr:translate-x-full rtl:-translate-x-full"
        leave-active-class="transition-transform duration-150 ease-in"
        leave-to-class="ltr:translate-x-full rtl:-translate-x-full"
    >
        <aside
            v-if="open"
            ref="panel"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
            tabindex="-1"
            class="fixed inset-y-0 end-0 z-[70] flex w-full max-w-[440px] flex-col border-s-[1.5px] border-sand-tint bg-surface-container-lowest shadow-card-hover outline-none"
        >
            <header
                class="flex h-16 shrink-0 items-center justify-between border-b-[1.5px] border-sand-tint px-space-lg"
            >
                <h2 class="text-headline-sm font-semibold text-ink">
                    {{ title }}
                </h2>
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded text-secondary transition-colors hover:bg-surface-container hover:text-on-surface"
                    aria-label="إغلاق"
                    @click="emit('close')"
                >
                    <span class="material-symbols-outlined text-[20px]"
                        >close</span
                    >
                </button>
            </header>

            <div class="flex-1 overflow-y-auto px-space-lg py-space-lg">
                <slot />
            </div>

            <footer
                v-if="$slots.footer"
                class="flex shrink-0 items-center justify-end gap-space-sm border-t-[1.5px] border-sand-tint px-space-lg py-space-md"
            >
                <slot name="footer" />
            </footer>
        </aside>
    </Transition>
</template>
