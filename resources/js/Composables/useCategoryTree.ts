import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { CategoryNode, CategoryParentOption, CategoryRow } from '@/types';

export type CategoryStatusFilter = 'all' | 'active' | 'inactive';

// WHY: Tree state (expand/collapse, filters) lives in a composable so the page
// stays a thin layout and the logic can be reused by other tree pickers.
export function useCategoryTree(tree: MaybeRefOrGetter<CategoryNode[]>) {
    const search = ref('');
    const status = ref<CategoryStatusFilter>('all');
    const collapsed = ref<number[]>([]);

    const isFiltering = computed(
        () => search.value.trim() !== '' || status.value !== 'all',
    );

    function matches(node: CategoryNode): boolean {
        const term = search.value.trim().toLowerCase();
        const matchesSearch =
            term === '' ||
            node.name_ar.toLowerCase().includes(term) ||
            node.name_en.toLowerCase().includes(term) ||
            node.slug.toLowerCase().includes(term);
        const matchesStatus =
            status.value === 'all' ||
            (status.value === 'active') === node.is_active;

        return matchesSearch && matchesStatus;
    }

    // A node stays when it matches or when any descendant matches, so a hit is never orphaned.
    function filterNodes(nodes: CategoryNode[]): CategoryNode[] {
        return nodes.flatMap((node) => {
            const children = filterNodes(node.children);

            return matches(node) || children.length > 0
                ? [{ ...node, children }]
                : [];
        });
    }

    function flatten(nodes: CategoryNode[], depth: number): CategoryRow[] {
        return nodes.flatMap((node) => {
            const hasChildren = node.children.length > 0;
            const expanded =
                isFiltering.value || !collapsed.value.includes(node.id);
            const row: CategoryRow = { node, depth, hasChildren, expanded };

            return expanded && hasChildren
                ? [row, ...flatten(node.children, depth + 1)]
                : [row];
        });
    }

    const rows = computed<CategoryRow[]>(() =>
        flatten(filterNodes(toValue(tree)), 0),
    );

    const totalCount = computed(() => countNodes(toValue(tree)));

    function countNodes(nodes: CategoryNode[]): number {
        return nodes.reduce(
            (sum, node) => sum + 1 + countNodes(node.children),
            0,
        );
    }

    function toggle(id: number): void {
        collapsed.value = collapsed.value.includes(id)
            ? collapsed.value.filter((item) => item !== id)
            : [...collapsed.value, id];
    }

    function reset(): void {
        search.value = '';
        status.value = 'all';
    }

    // The drawer's parent select: the whole tree, indented, minus the category
    // being edited and everything under it (a category cannot move under itself).
    function parentOptions(excludeId: number | null): CategoryParentOption[] {
        const walk = (
            nodes: CategoryNode[],
            depth: number,
        ): CategoryParentOption[] =>
            nodes.flatMap((node) =>
                node.id === excludeId
                    ? []
                    : [
                          { id: node.id, label: node.name_ar, depth },
                          ...walk(node.children, depth + 1),
                      ],
            );

        return walk(toValue(tree), 0);
    }

    return {
        search,
        status,
        isFiltering,
        rows,
        totalCount,
        toggle,
        reset,
        parentOptions,
    };
}
