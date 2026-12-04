<script setup lang="ts">
import { computed } from 'vue';
import AppSearchSelect from '@/Components/Shared/AppSearchSelect.vue';
import type { HomeCategory } from '@/types';

const props = defineProps<{
    id: string;
    categories: HomeCategory[];
}>();

const model = defineModel<string>({ required: true });

// The tree as one list: each parent, then its children.
const options = computed(() => [
    { value: '', label: 'جميع التصنيفات الهندسية' },
    ...props.categories.flatMap((parent) => [
        {
            value: parent.slug,
            label: parent.name_ar,
            level: 'parent' as const,
        },
        ...parent.children.map((child) => ({
            value: child.slug,
            label: child.name_ar,
            level: 'child' as const,
        })),
    ]),
]);
</script>

<template>
    <AppSearchSelect
        :id="id"
        v-model="model"
        :options="options"
        search-placeholder="ابحث عن تصنيف..."
    />
</template>
