<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ListingStatusChip from '@/Components/Admin/Listings/ListingStatusChip.vue';
import { usePermissions } from '@/Composables/usePermissions';
import { formatDate } from '@/lib/format';
import { listingTypeLabel } from '@/lib/listingLabels';
import type { ListingItem } from '@/types';

const props = defineProps<{
    listing: ListingItem;
}>();

const emit = defineEmits<{
    status: [];
    remove: [];
    restore: [];
}>();

const { can } = usePermissions();

const isDeleted = computed(() => props.listing.deleted_at !== null);
const editHref = computed(
    () => `/admin/listings/${props.listing.public_id}/edit`,
);

const createdAt = computed(() => formatDate(props.listing.created_at));

// Sale offers are the primary CTA colour, rent offers are ink, requests are outlined (design system 9.3).
const typeClasses = computed(() => {
    if (props.listing.direction === 'request') {
        return 'border-[1.5px] border-ink/30 bg-surface text-ink';
    }

    return props.listing.deal_type === 'sale'
        ? 'bg-survey-orange text-white'
        : 'bg-ink text-white';
});

const actionButton =
    'flex h-8 w-8 items-center justify-center rounded text-ink-muted transition-colors hover:bg-surface-container hover:text-ink';
</script>

<template>
    <tr
        class="transition-colors duration-150 hover:bg-surface-container-low"
        :class="{ 'opacity-60': isDeleted }"
    >
        <!-- Listing: cover + title + model -->
        <td class="px-5 py-3.5">
            <div class="flex min-w-[260px] items-center gap-3">
                <div
                    class="relative h-14 w-14 shrink-0 overflow-hidden rounded-md border-[1.5px] border-sand-tint bg-surface-container"
                >
                    <img
                        v-if="listing.cover_thumb_url"
                        :src="listing.cover_thumb_url"
                        :alt="listing.title"
                        loading="lazy"
                        class="h-full w-full object-cover"
                    />
                    <span
                        v-else
                        class="material-symbols-outlined flex h-full w-full items-center justify-center text-[24px] text-outline-variant"
                        aria-hidden="true"
                        >image</span
                    >
                    <span
                        v-if="listing.photos.length > 1"
                        class="absolute end-0.5 bottom-0.5 rounded-full bg-ink/80 px-1.5 font-mono text-label-code-sm text-white"
                    >
                        {{ listing.photos.length }}
                    </span>
                </div>

                <div class="min-w-0 space-y-0.5">
                    <Link
                        v-if="can('listings.edit') && !isDeleted"
                        :href="editHref"
                        class="line-clamp-2 text-body-md font-semibold text-ink transition-colors hover:text-survey-orange"
                    >
                        {{ listing.title }}
                    </Link>
                    <span
                        v-else
                        class="line-clamp-2 text-body-md font-semibold text-ink"
                    >
                        {{ listing.title }}
                    </span>
                    <p
                        v-if="listing.model_name"
                        class="w-fit max-w-full truncate font-mono text-label-code-md text-ink-muted"
                        dir="ltr"
                    >
                        {{ listing.model_name }}
                    </p>
                </div>
            </div>
        </td>

        <!-- Owner -->
        <td class="px-5 py-3.5">
            <div class="min-w-[160px] space-y-0.5">
                <p class="truncate text-body-sm font-medium text-ink">
                    {{ listing.account.display_name }}
                </p>
                <p
                    class="w-fit max-w-full truncate font-mono text-label-code-md text-ink-muted"
                    dir="ltr"
                >
                    {{ listing.account.email }}
                </p>
            </div>
        </td>

        <!-- Type -->
        <td class="px-5 py-3.5">
            <span
                class="inline-flex items-center rounded-full px-2.5 py-1 text-label-code-lg font-bold whitespace-nowrap"
                :class="typeClasses"
            >
                {{ listingTypeLabel(listing.direction, listing.deal_type) }}
            </span>
        </td>

        <!-- Category + brand -->
        <td class="px-5 py-3.5">
            <div class="min-w-[130px] space-y-0.5">
                <p class="text-body-sm font-medium text-ink">
                    {{ listing.category_name }}
                </p>
                <p
                    v-if="listing.brand_name"
                    class="text-body-sm text-ink-muted"
                >
                    {{ listing.brand_name }}
                </p>
            </div>
        </td>

        <!-- Governorate -->
        <td class="px-5 py-3.5 text-body-sm whitespace-nowrap text-ink">
            {{ listing.governorate_name }}
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5">
            <div class="max-w-[200px] space-y-1.5">
                <ListingStatusChip
                    :status="listing.status"
                    :deleted="isDeleted"
                />
                <p
                    v-if="
                        listing.status === 'hidden' && listing.moderation_note
                    "
                    class="line-clamp-2 text-body-sm text-ink-muted"
                    :title="listing.moderation_note"
                >
                    {{ listing.moderation_note }}
                </p>
            </div>
        </td>

        <!-- Created date -->
        <td class="px-5 py-3.5 text-body-sm whitespace-nowrap text-ink-muted">
            {{ createdAt }}
        </td>

        <!-- Actions -->
        <td class="px-5 py-3.5">
            <div class="flex items-center justify-center gap-2">
                <template v-if="isDeleted">
                    <button
                        v-if="can('listings.delete')"
                        type="button"
                        :class="actionButton"
                        title="استعادة"
                        aria-label="استعادة الإعلان"
                        @click="emit('restore')"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >restore_from_trash</span
                        >
                    </button>
                </template>

                <template v-else>
                    <Link
                        v-if="can('listings.edit')"
                        :href="editHref"
                        :class="actionButton"
                        title="تعديل"
                        aria-label="تعديل الإعلان"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >edit</span
                        >
                    </Link>
                    <button
                        v-if="can('listings.moderate')"
                        type="button"
                        :class="actionButton"
                        title="تغيير الحالة"
                        aria-label="تغيير حالة الإعلان"
                        @click="emit('status')"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >fact_check</span
                        >
                    </button>
                    <button
                        v-if="can('listings.delete')"
                        type="button"
                        class="flex h-8 w-8 items-center justify-center rounded text-error transition-colors hover:bg-error-container"
                        title="حذف"
                        aria-label="حذف الإعلان"
                        @click="emit('remove')"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >delete</span
                        >
                    </button>
                </template>
            </div>
        </td>
    </tr>
</template>
