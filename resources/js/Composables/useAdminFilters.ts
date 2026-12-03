import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { AdminListItem } from '@/types';

export type AdminStatusFilter = 'all' | 'active' | 'inactive';

// WHY: The staff list stays small, so filtering happens in the browser.
export function useAdminFilters(admins: MaybeRefOrGetter<AdminListItem[]>) {
    const search = ref('');
    const status = ref<AdminStatusFilter>('all');

    const isFiltering = computed(
        () => search.value.trim() !== '' || status.value !== 'all',
    );

    const rows = computed<AdminListItem[]>(() => {
        const term = search.value.trim().toLowerCase();

        return toValue(admins).filter((admin) => {
            const matchesSearch =
                term === '' ||
                admin.name.toLowerCase().includes(term) ||
                admin.email.toLowerCase().includes(term) ||
                admin.roles.some((role) => role.toLowerCase().includes(term));
            const matchesStatus =
                status.value === 'all' ||
                (status.value === 'active') === admin.is_active;

            return matchesSearch && matchesStatus;
        });
    });

    const totalCount = computed(() => toValue(admins).length);

    function reset(): void {
        search.value = '';
        status.value = 'all';
    }

    return { search, status, isFiltering, rows, totalCount, reset };
}
