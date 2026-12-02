<script setup lang="ts">
import { computed } from 'vue';
import CategoryIcon from '@/Components/Shared/CategoryIcon.vue';
import type { CategoryRow } from '@/types';

const props = defineProps<{
    row: CategoryRow;
}>();

const emit = defineEmits<{
    toggle: [];
    edit: [];
    addChild: [];
    toggleActive: [];
    remove: [];
}>();

const node = computed(() => props.row.node);

// WHY: Full class names (not built strings) so Tailwind can see them at build time.
const indentClasses = ['ps-0', 'ps-8', 'ps-16', 'ps-24', 'ps-32'];
const indent = computed(
    () => indentClasses[Math.min(props.row.depth, indentClasses.length - 1)],
);

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr class="transition-colors duration-150 hover:bg-surface-container-low">
        <!-- Category: chevron, icon, names -->
        <td class="px-5 py-3.5">
            <div class="flex items-center gap-3" :class="indent">
                <span
                    v-if="row.depth > 0"
                    class="-mt-4 h-4 w-4 shrink-0 rounded-es-md border-s-2 border-b-2 border-sand-tint"
                    aria-hidden="true"
                />

                <button
                    v-if="row.hasChildren"
                    type="button"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                    :aria-label="
                        row.expanded
                            ? 'طي التصنيفات الفرعية'
                            : 'عرض التصنيفات الفرعية'
                    "
                    :aria-expanded="row.expanded"
                    @click="emit('toggle')"
                >
                    <span class="material-symbols-outlined text-[20px]">
                        {{ row.expanded ? 'expand_more' : 'chevron_left' }}
                    </span>
                </button>
                <span v-else class="h-7 w-7 shrink-0" aria-hidden="true" />

                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md border-[1.5px] p-2"
                    :class="
                        node.is_active
                            ? 'border-survey-orange/25 bg-survey-orange-soft text-survey-orange'
                            : 'border-sand-tint bg-surface-container text-outline'
                    "
                >
                    <CategoryIcon :name="node.icon" class="h-full w-full" />
                </span>

                <div class="flex min-w-0 flex-col gap-0.5">
                    <span
                        class="truncate font-semibold text-ink"
                        :class="
                            row.depth === 0 ? 'text-body-md' : 'text-body-sm'
                        "
                    >
                        {{ node.name_ar }}
                    </span>
                    <span
                        class="truncate font-mono text-label-code-md text-ink-muted"
                        dir="ltr"
                    >
                        {{ node.name_en }}
                    </span>
                </div>
            </div>
        </td>

        <!-- Slug -->
        <td class="px-5 py-3.5">
            <span
                class="font-mono text-label-code-md whitespace-nowrap text-ink-muted"
                dir="ltr"
            >
                /{{ node.slug }}
            </span>
        </td>

        <!-- Listings count -->
        <td class="px-5 py-3.5 text-center">
            <span
                class="inline-flex min-w-8 items-center justify-center rounded-full bg-surface-container px-2.5 py-0.5 font-mono text-label-code-lg text-ink"
            >
                {{ node.listings_count }}
            </span>
        </td>

        <!-- Sort order -->
        <td class="px-5 py-3.5 text-center">
            <span class="font-mono text-label-code-lg text-ink">
                {{ node.sort_order }}
            </span>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-label-code-lg font-medium"
                :class="
                    node.is_active
                        ? 'border-verified-green/30 bg-tertiary-fixed/40 text-on-tertiary-container'
                        : 'border-sand-tint bg-surface-container text-ink-muted'
                "
            >
                <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="node.is_active ? 'bg-verified-green' : 'bg-outline'"
                />
                {{ node.is_active ? 'مفعّل' : 'معطّل' }}
            </span>
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    :class="actionButton"
                    title="تعديل"
                    aria-label="تعديل التصنيف"
                    @click="emit('edit')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >edit</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    title="إضافة تصنيف فرعي"
                    aria-label="إضافة تصنيف فرعي"
                    @click="emit('addChild')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >add_circle</span
                    >
                </button>
                <button
                    type="button"
                    :class="actionButton"
                    :title="node.is_active ? 'إخفاء' : 'تفعيل'"
                    :aria-label="
                        node.is_active ? 'إخفاء التصنيف' : 'تفعيل التصنيف'
                    "
                    @click="emit('toggleActive')"
                >
                    <span class="material-symbols-outlined text-[18px]">
                        {{ node.is_active ? 'visibility' : 'visibility_off' }}
                    </span>
                </button>
                <button
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                    title="حذف"
                    aria-label="حذف التصنيف"
                    @click="emit('remove')"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >delete</span
                    >
                </button>
            </div>
        </td>
    </tr>
</template>
