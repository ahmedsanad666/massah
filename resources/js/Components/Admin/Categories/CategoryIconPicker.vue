<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import CategoryIcon from '@/Components/Shared/CategoryIcon.vue';

defineProps<{
    icons: string[];
    invalid?: boolean;
}>();

const model = defineModel<string>({ required: true });

const open = ref(false);
const root = ref<HTMLElement | null>(null);

function label(key: string): string {
    return key.toUpperCase();
}

function choose(key: string): void {
    model.value = key;
    open.value = false;
}

function onPointerDown(event: MouseEvent): void {
    if (open.value && !root.value?.contains(event.target as Node)) {
        open.value = false;
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (open.value && event.key === 'Escape') {
        // WHY: Stop here so Escape closes only the picker, not the whole drawer behind it.
        event.stopPropagation();
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', onPointerDown);
    window.addEventListener('keydown', onKeydown, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onPointerDown);
    window.removeEventListener('keydown', onKeydown, true);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            class="flex h-12 w-full items-center gap-3 rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors focus:border-survey-orange focus:bg-surface-container-lowest focus:outline-none"
            :class="invalid ? 'border-error' : 'border-sand-tint'"
            aria-haspopup="listbox"
            :aria-expanded="open"
            @click="open = !open"
        >
            <CategoryIcon
                v-if="model"
                :name="model"
                class="h-5 w-5 text-survey-orange"
            />
            <span class="flex-1 font-mono text-label-code-lg" dir="ltr">
                {{ model || 'اختر أيقونة' }}
            </span>
            <span
                class="material-symbols-outlined text-[20px] text-secondary transition-transform"
                :class="open ? 'rotate-180' : ''"
                >expand_more</span
            >
        </button>

        <div
            v-if="open"
            role="listbox"
            class="absolute inset-x-0 top-full z-10 mt-2 max-h-72 overflow-y-auto rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest p-space-sm shadow-card-hover"
        >
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <button
                    v-for="key in icons"
                    :key="key"
                    type="button"
                    role="option"
                    :aria-selected="key === model"
                    class="flex flex-col items-center gap-1.5 rounded-md border-[1.5px] px-1 py-3 transition-colors"
                    :class="
                        key === model
                            ? 'border-survey-orange bg-survey-orange-soft text-survey-orange'
                            : 'border-transparent text-ink-muted hover:bg-surface-container hover:text-ink'
                    "
                    @click="choose(key)"
                >
                    <CategoryIcon :name="key" class="h-6 w-6" />
                    <span
                        class="text-center font-mono text-label-code-sm"
                        dir="ltr"
                        >{{ label(key) }}</span
                    >
                </button>
            </div>
        </div>
    </div>
</template>
