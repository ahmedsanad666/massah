import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { BrandItem } from '@/types';

export type BrandStatusFilter = 'all' | 'active' | 'inactive';

// WHY: Filter state lives in a composable so the page stays a thin layout.
// The list is small, so filtering happens in the browser with no extra requests.
export function useBrandFilters(brands: MaybeRefOrGetter<BrandItem[]>) {
    const search = ref('');
    const status = ref<BrandStatusFilter>('all');

    const isFiltering = computed(
        () => search.value.trim() !== '' || status.value !== 'all',
    );

    const rows = computed<BrandItem[]>(() => {
        const term = search.value.trim().toLowerCase();

        return toValue(brands).filter((brand) => {
            const matchesSearch =
                term === '' ||
                brand.name.toLowerCase().includes(term) ||
                brand.slug.toLowerCase().includes(term);
            const matchesStatus =
                status.value === 'all' ||
                (status.value === 'active') === brand.is_active;

            return matchesSearch && matchesStatus;
        });
    });

    const totalCount = computed(() => toValue(brands).length);

    function reset(): void {
        search.value = '';
        status.value = 'all';
    }

    return { search, status, isFiltering, rows, totalCount, reset };
}
