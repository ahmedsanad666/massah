import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { OrganizationTypeItem } from '@/types';

export type OrganizationTypeStatusFilter = 'all' | 'active' | 'inactive';

// WHY: Filter state lives in a composable so the page stays a thin layout.
// The list is small, so filtering happens in the browser with no extra requests.
export function useOrganizationTypeFilters(
    types: MaybeRefOrGetter<OrganizationTypeItem[]>,
) {
    const search = ref('');
    const status = ref<OrganizationTypeStatusFilter>('all');

    const isFiltering = computed(
        () => search.value.trim() !== '' || status.value !== 'all',
    );

    const rows = computed<OrganizationTypeItem[]>(() => {
        const term = search.value.trim().toLowerCase();

        return toValue(types).filter((type) => {
            const matchesSearch =
                term === '' ||
                type.name_ar.toLowerCase().includes(term) ||
                type.name_en.toLowerCase().includes(term) ||
                type.slug.toLowerCase().includes(term);
            const matchesStatus =
                status.value === 'all' ||
                (status.value === 'active') === type.is_active;

            return matchesSearch && matchesStatus;
        });
    });

    const totalCount = computed(() => toValue(types).length);

    function reset(): void {
        search.value = '';
        status.value = 'all';
    }

    return { search, status, isFiltering, rows, totalCount, reset };
}
