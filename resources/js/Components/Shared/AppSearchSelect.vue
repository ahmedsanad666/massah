<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{
    id: string;
    searchPlaceholder: string;
    // "parent" is bold, "child" is indented under it. Leave `level` out for a flat list.
    options: { value: string; label: string; level?: 'parent' | 'child' }[];
}>();

const model = defineModel<string>({ required: true });

const open = ref(false);
const term = ref('');
const active = ref(0);
const root = ref<HTMLElement | null>(null);
const trigger = ref<HTMLButtonElement | null>(null);
const searchInput = ref<HTMLInputElement | null>(null);

const selectedLabel = computed(
    () =>
        props.options.find((option) => option.value === model.value)?.label ??
        '',
);

const results = computed(() => {
    const needle = normalize(term.value.trim());

    return props.options.filter((option) =>
        normalize(option.label).includes(needle),
    );
});

// WHY: People type "الاسكندريه" for "الإسكندرية". Folding these letters makes both match.
// NFD splits أ, إ and آ into ا plus a mark, then every mark (and tashkeel) is removed.
function normalize(text: string): string {
    return text
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .replace(/ة/g, 'ه')
        .replace(/ى/g, 'ي');
}

function scrollToActive(): void {
    root.value
        ?.querySelector('[data-active="true"]')
        ?.scrollIntoView({ block: 'nearest' });
}

async function show(): Promise<void> {
    term.value = '';
    active.value = Math.max(
        props.options.findIndex((option) => option.value === model.value),
        0,
    );
    open.value = true;

    await nextTick();
    searchInput.value?.focus();
    scrollToActive();
}

function close(): void {
    open.value = false;
    trigger.value?.focus();
}

function toggle(): void {
    if (open.value) {
        close();
    } else {
        void show();
    }
}

function choose(value: string): void {
    model.value = value;
    close();
}

async function move(step: number): Promise<void> {
    const count = results.value.length;

    if (count === 0) {
        return;
    }

    active.value = (active.value + step + count) % count;
    await nextTick();
    scrollToActive();
}

function chooseActive(): void {
    const option = results.value[active.value];

    if (option) {
        choose(option.value);
    }
}

function onFocusOut(event: FocusEvent): void {
    if (!root.value?.contains(event.relatedTarget as Node | null)) {
        open.value = false;
    }
}
</script>

<template>
    <div ref="root" class="relative" @focusout="onFocusOut">
        <!-- mousedown.prevent keeps focus in place, so a click on the open trigger closes it once. -->
        <button
            :id="id"
            ref="trigger"
            type="button"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open"
            :aria-controls="`${id}-list`"
            class="flex h-11 w-full items-center justify-between gap-2 rounded-md border-[1.5px] bg-sand/30 px-3 text-start text-body-sm text-ink focus:border-survey-orange focus:outline-none"
            :class="open ? 'border-survey-orange' : 'border-sand-tint'"
            @mousedown.prevent
            @click="toggle"
        >
            <span class="truncate">{{ selectedLabel }}</span>
            <span
                class="material-symbols-outlined shrink-0 text-[20px]! text-ink-muted transition-transform"
                :class="{ 'rotate-180': open }"
                aria-hidden="true"
                >expand_more</span
            >
        </button>

        <div
            v-if="open"
            class="absolute start-0 top-full z-20 mt-2 w-full min-w-60 overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest shadow-card-hover"
        >
            <div
                class="flex items-center gap-2 border-b border-sand-tint px-3 text-survey-orange"
            >
                <span
                    class="material-symbols-outlined text-[18px]!"
                    aria-hidden="true"
                    >search</span
                >
                <!-- Enter must pick an option, not submit the form around this field. -->
                <input
                    ref="searchInput"
                    v-model="term"
                    type="text"
                    autocomplete="off"
                    :placeholder="searchPlaceholder"
                    :aria-label="searchPlaceholder"
                    :aria-controls="`${id}-list`"
                    :aria-activedescendant="
                        results.length > 0
                            ? `${id}-option-${active}`
                            : undefined
                    "
                    class="h-11 w-full min-w-0 bg-transparent text-body-sm text-ink placeholder:text-ink-muted/60 focus:outline-none"
                    @input="active = 0"
                    @keydown.down.prevent="move(1)"
                    @keydown.up.prevent="move(-1)"
                    @keydown.enter.prevent="chooseActive"
                    @keydown.esc.prevent="close"
                />
            </div>

            <ul
                :id="`${id}-list`"
                role="listbox"
                class="max-h-72 overflow-y-auto p-1.5"
                @mousedown.prevent
            >
                <li
                    v-for="(option, index) in results"
                    :id="`${id}-option-${index}`"
                    :key="option.value"
                    role="option"
                    :aria-selected="option.value === model"
                    :data-active="index === active"
                    class="flex cursor-pointer items-center gap-2 rounded border-s-[3px] px-3 py-2 text-body-sm text-ink"
                    :class="[
                        option.value === model
                            ? 'border-survey-orange font-semibold'
                            : 'border-transparent',
                        index === active ? 'bg-surface-container-low' : '',
                        option.level === 'parent' ? 'font-bold' : '',
                        option.level === 'child' ? 'ps-6' : '',
                    ]"
                    @click="choose(option.value)"
                    @mousemove="active = index"
                >
                    <span
                        v-if="option.level === 'child'"
                        class="size-1.5 shrink-0 rounded-full bg-survey-orange"
                        aria-hidden="true"
                    />
                    {{ option.label }}
                </li>
            </ul>
            <p
                v-if="results.length === 0"
                role="status"
                class="px-4 pb-4 text-center text-body-sm text-ink-muted"
            >
                لا توجد نتائج مطابقة.
            </p>
        </div>
    </div>
</template>
