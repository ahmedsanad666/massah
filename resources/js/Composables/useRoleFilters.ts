import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { RoleListItem } from '@/types';

// WHY: The role list stays small, so filtering happens in the browser.
export function useRoleFilters(roles: MaybeRefOrGetter<RoleListItem[]>) {
    const search = ref('');

    const isFiltering = computed(() => search.value.trim() !== '');

    const rows = computed<RoleListItem[]>(() => {
        const term = search.value.trim().toLowerCase();

        return toValue(roles).filter(
            (role) => term === '' || role.name.toLowerCase().includes(term),
        );
    });

    const totalCount = computed(() => toValue(roles).length);

    function reset(): void {
        search.value = '';
    }

    return { search, isFiltering, rows, totalCount, reset };
}
