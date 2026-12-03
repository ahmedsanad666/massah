import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import type { AccountFilters, AccountFilterState } from '@/types';

const SEARCH_DEBOUNCE_MS = 350;

// WHY: The list is paginated, so filtering happens on the server. This composable owns the form state
// and turns every change into one Inertia visit, so the page component stays a thin layout.
export function useAccountFilters(initial: AccountFilters, url: string) {
    const state = reactive<AccountFilterState>({
        search: initial.search ?? '',
        account_type: initial.account_type ?? '',
        verified: initial.verified ?? '',
        active: initial.active ?? '',
    });

    const loading = ref(false);

    const query = computed<Record<string, string>>(() => {
        const params: Record<string, string> = {};
        const search = state.search.trim();

        if (search !== '') {
            params.search = search;
        }
        if (state.account_type !== '') {
            params.account_type = state.account_type;
        }
        if (state.verified !== '') {
            params.verified = state.verified;
        }
        if (state.active !== '') {
            params.active = state.active;
        }

        return params;
    });

    const isFiltering = computed(() => Object.keys(query.value).length > 0);

    let timer: ReturnType<typeof setTimeout> | undefined;
    let lastSearch = state.search;

    function visit(params: Record<string, string>): void {
        router.get(url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['accounts', 'filters'],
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

        const searchChanged = state.search !== lastSearch;
        lastSearch = state.search;

        if (searchChanged) {
            timer = setTimeout(() => visit(params), SEARCH_DEBOUNCE_MS);

            return;
        }

        visit(params);
    });

    onBeforeUnmount(() => clearTimeout(timer));

    function reset(): void {
        state.search = '';
        state.account_type = '';
        state.verified = '';
        state.active = '';
    }

    return { state, loading, isFiltering, reset };
}
