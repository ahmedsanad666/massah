<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { inputClass } from '@/Components/Admin/Settings/fieldClasses';
import type { ListingAccountOption } from '@/types';

defineProps<{
    id: string;
    error?: string;
}>();

// WHY: The form stores only the account's public_id (a ULID). The internal id never reaches the browser.
const model = defineModel<string>({ required: true });

const MIN_LENGTH = 2;
const DEBOUNCE_MS = 300;

const typeLabels: Record<ListingAccountOption['account_type'], string> = {
    individual: 'فرد',
    organization: 'منظمة',
};

const term = ref('');
const results = ref<ListingAccountOption[]>([]);
const selected = ref<ListingAccountOption | null>(null);
const open = ref(false);
const loading = ref(false);
const searched = ref(false);
const active = ref(-1);

let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

const showEmpty = computed(
    () =>
        open.value &&
        searched.value &&
        !loading.value &&
        results.value.length === 0,
);

// The page resets the form after some saves, so follow an outside clear.
watch(model, (value) => {
    if (value === '') {
        selected.value = null;
    }
});

async function search(query: string): Promise<void> {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;

    try {
        const response = await fetch(
            `/admin/listings/accounts/search?q=${encodeURIComponent(query)}`,
            {
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            },
        );

        if (!response.ok) {
            throw new Error(`Search failed: ${response.status}`);
        }

        const body = (await response.json()) as {
            data: ListingAccountOption[];
        };
        results.value = body.data;
        searched.value = true;
        active.value = body.data.length > 0 ? 0 : -1;
    } catch (error) {
        // An aborted request just means a newer search replaced it.
        if (error instanceof DOMException && error.name === 'AbortError') {
            return;
        }

        results.value = [];
        searched.value = true;
    }

    loading.value = false;
}

// WHY: Wait for a pause in typing so one search runs per word, not per keystroke.
function onInput(): void {
    clearTimeout(timer);
    const query = term.value.trim();

    if (query.length < MIN_LENGTH) {
        controller?.abort();
        results.value = [];
        searched.value = false;
        loading.value = false;
        open.value = false;

        return;
    }

    open.value = true;
    timer = setTimeout(() => void search(query), DEBOUNCE_MS);
}

function choose(account: ListingAccountOption): void {
    selected.value = account;
    model.value = account.public_id;
    term.value = '';
    results.value = [];
    searched.value = false;
    open.value = false;
}

function clear(): void {
    selected.value = null;
    model.value = '';
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        open.value = false;

        return;
    }

    if (!open.value || results.value.length === 0) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        active.value = (active.value + 1) % results.value.length;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        active.value =
            (active.value - 1 + results.value.length) % results.value.length;
    } else if (event.key === 'Enter' && active.value >= 0) {
        // Enter must pick the account, not submit the whole listing form.
        event.preventDefault();
        choose(results.value[active.value]);
    }
}

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>

<template>
    <div class="relative">
        <!-- Chosen account -->
        <div
            v-if="selected"
            class="flex items-center gap-3 rounded border-[1.5px] bg-surface-container-low px-3.5 py-2.5"
            :class="error ? 'border-error' : 'border-sand-tint'"
        >
            <span
                class="material-symbols-outlined text-[22px] text-survey-orange"
                aria-hidden="true"
                >{{
                    selected.account_type === 'organization'
                        ? 'apartment'
                        : 'person'
                }}</span
            >
            <div class="min-w-0 flex-1">
                <p class="truncate text-body-md font-semibold text-ink">
                    {{ selected.display_name }}
                </p>
                <p
                    class="w-fit max-w-full truncate text-body-sm text-ink-muted"
                    dir="ltr"
                >
                    {{ selected.email }}
                </p>
            </div>
            <span
                class="shrink-0 rounded-full border border-sand-tint bg-surface px-2.5 py-0.5 text-label-code-md text-ink-muted"
            >
                {{ typeLabels[selected.account_type] }}
            </span>
            <button
                type="button"
                class="h-9 shrink-0 rounded px-3 text-body-sm font-semibold text-survey-orange transition-colors hover:bg-surface-container"
                @click="clear"
            >
                تغيير
            </button>
        </div>

        <!-- Search box -->
        <template v-else>
            <div class="relative">
                <span
                    class="material-symbols-outlined pointer-events-none absolute start-3.5 top-3 text-[20px] text-ink-muted [direction:rtl]!"
                    aria-hidden="true"
                    >search</span
                >
                <input
                    :id="id"
                    v-model="term"
                    type="text"
                    role="combobox"
                    autocomplete="off"
                    aria-autocomplete="list"
                    :aria-expanded="open"
                    :aria-controls="`${id}-list`"
                    placeholder="ابحث بالاسم أو البريد الإلكتروني..."
                    :class="[inputClass(error), 'ps-11']"
                    @input="onInput"
                    @keydown="onKeydown"
                    @blur="open = false"
                    @focus="open = results.length > 0 || showEmpty"
                />
                <span
                    v-if="loading"
                    class="material-symbols-outlined absolute end-3.5 top-3 animate-spin text-[20px] text-ink-muted"
                    aria-hidden="true"
                    >progress_activity</span
                >
            </div>

            <ul
                v-if="open && results.length > 0"
                :id="`${id}-list`"
                role="listbox"
                class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest py-1 shadow-card-hover"
            >
                <li
                    v-for="(account, index) in results"
                    :key="account.public_id"
                    role="option"
                    :aria-selected="index === active"
                    class="flex cursor-pointer items-center gap-3 px-3.5 py-2.5"
                    :class="
                        index === active
                            ? 'bg-surface-container'
                            : 'hover:bg-surface-container-low'
                    "
                    @mousedown.prevent="choose(account)"
                    @mouseenter="active = index"
                >
                    <span
                        class="material-symbols-outlined text-[20px] text-ink-muted"
                        aria-hidden="true"
                        >{{
                            account.account_type === 'organization'
                                ? 'apartment'
                                : 'person'
                        }}</span
                    >
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-body-md font-semibold text-ink">
                            {{ account.display_name }}
                        </p>
                        <p
                            class="w-fit max-w-full truncate text-body-sm text-ink-muted"
                            dir="ltr"
                        >
                            {{ account.email }}
                        </p>
                    </div>
                    <span class="shrink-0 text-label-code-md text-ink-muted">
                        {{ typeLabels[account.account_type] }}
                    </span>
                </li>
            </ul>

            <p
                v-if="showEmpty"
                class="absolute inset-x-0 top-full z-20 mt-1 rounded-md border-[1.5px] border-sand-tint bg-surface-container-lowest px-3.5 py-3 text-body-sm text-ink-muted shadow-card-hover"
            >
                لا توجد حسابات مطابقة.
            </p>
        </template>
    </div>
</template>
