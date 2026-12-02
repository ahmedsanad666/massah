import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import type { ListingFilters, ListingFilterState } from '@/types';

const SEARCH_DEBOUNCE_MS = 350;

// WHY: The list is paginated, so filtering happens on the server. This composable owns the form state
// and turns every change into one Inertia visit, so the page component stays a thin layout.
export function useListingFilters(initial: ListingFilters, url: string) {
    const state = reactive<ListingFilterState>({
        search: initial.search ?? '',
        status: initial.status ?? '',
        direction: initial.direction ?? '',
        deal_type: initial.deal_type ?? '',
        category_id: initial.category_id ?? '',
        brand_id: initial.brand_id ?? '',
        governorate_id: initial.governorate_id ?? '',
        trashed: initial.trashed ?? 'without',
    });

    const loading = ref(false);

    // Only filled keys are sent, so the URL stays clean and `page` resets to 1 on every change.
    const query = computed<Record<string, string | number>>(() => {
        const params: Record<string, string | number> = {};
        const search = state.search.trim();

        if (search !== '') {
            params.search = search;
        }
        if (state.status !== '') {
            params.status = state.status;
        }
        if (state.direction !== '') {
            params.direction = state.direction;
        }
        if (state.deal_type !== '') {
            params.deal_type = state.deal_type;
        }
        if (state.category_id !== '') {
            params.category_id = state.category_id;
        }
        if (state.brand_id !== '') {
            params.brand_id = state.brand_id;
        }
        if (state.governorate_id !== '') {
            params.governorate_id = state.governorate_id;
        }
        if (state.trashed !== 'without') {
            params.trashed = state.trashed;
        }

        return params;
    });

    const isFiltering = computed(() => Object.keys(query.value).length > 0);

    let timer: ReturnType<typeof setTimeout> | undefined;
    let lastSearch = state.search;

    function visit(params: Record<string, string | number>): void {
        router.get(url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['listings', 'filters'],
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        });
    }

    watch(query, (params) => {
        clearTimeout(timer);

        // Typing waits a moment; selects and pills apply at once.
        const searchChanged = state.search !== lastSearch;
        lastSearch = state.search;

        timer = setTimeout(
            () => visit(params),
            searchChanged ? SEARCH_DEBOUNCE_MS : 0,
        );
    });

    onBeforeUnmount(() => clearTimeout(timer));

    function reset(): void {
        state.search = '';
        state.status = '';
        state.direction = '';
        state.deal_type = '';
        state.category_id = '';
        state.brand_id = '';
        state.governorate_id = '';
        state.trashed = 'without';
    }

    return { state, loading, isFiltering, reset };
}
