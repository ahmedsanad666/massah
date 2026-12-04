<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ListingPhotoSlider from '@/Components/Public/ListingPhotoSlider.vue';
import WhatsAppIcon from '@/Components/Shared/WhatsAppIcon.vue';
import { conditionLabels, listingTypeLabel } from '@/lib/listingLabels';
import type {
    ListingDealType,
    ListingDirection,
    ListingSummary,
} from '@/types';

const props = defineProps<{
    listing: ListingSummary;
}>();

const MAX_ACCESSORIES = 2;

const types: Record<
    ListingDirection,
    Record<ListingDealType, { icon: string; status: string }>
> = {
    offer: {
        sale: { icon: 'sell', status: 'متاح للبيع' },
        rent: { icon: 'event_available', status: 'متاح للإيجار الفوري' },
    },
    request: {
        sale: { icon: 'shopping_cart', status: 'يبحث عن جهاز للشراء' },
        rent: { icon: 'search', status: 'يبحث عن جهاز للإيجار' },
    },
};

const type = computed(
    () => types[props.listing.direction][props.listing.deal_type],
);

// The card has room for a longer rental label than the search filter does.
const typeLabel = computed(() => {
    const { direction, deal_type: dealType } = props.listing;

    return direction === 'offer' && dealType === 'rent'
        ? 'عرض إيجار يومي / شهري'
        : listingTypeLabel(direction, dealType);
});

const condition = computed(() => {
    const { condition: value, has_warranty: hasWarranty } = props.listing;

    if (value === null) {
        return null;
    }

    // WHY: A new device can be listed without a warranty, so the text must not promise one.
    return value === 'new' && hasWarranty
        ? 'جديد بالكرتونة والضمان'
        : conditionLabels[value];
});

const equipment = computed(() =>
    [props.listing.brand?.name, props.listing.model_name]
        .filter(Boolean)
        .join(' · '),
);

const accessories = computed(() =>
    props.listing.accessories.slice(0, MAX_ACCESSORIES).join(' + '),
);
const moreAccessories = computed(
    () => props.listing.accessories.length - MAX_ACCESSORIES,
);

const href = computed(
    () => `/${props.listing.slug}-${props.listing.public_id}`,
);
const whatsappHref = computed(
    () => `https://wa.me/${props.listing.whatsapp_number.replace(/\D/g, '')}`,
);

const qualityBadge =
    'flex items-center gap-1 rounded bg-surface-container-lowest/90 px-2.5 py-1 text-[11px] font-semibold text-tertiary shadow-sm backdrop-blur-sm';
const row =
    'flex items-start justify-between gap-4 text-body-sm text-on-surface';
const divider = 'mt-3 border-t border-dashed border-outline-variant pt-3';
const rowLabel =
    'flex shrink-0 items-center gap-1 font-medium text-on-surface-variant';
</script>

<template>
    <article
        class="relative isolate flex flex-col overflow-hidden rounded-md border-[1.5px] border-outline-variant bg-surface-container-lowest transition duration-200 hover:-translate-y-0.5 hover:shadow-card-hover"
    >
        <!-- z-10 lifts the slider above the stretched card link, so it can be swiped.
             The labels ignore the pointer, so a swipe or click on them reaches the photo. -->
        <div
            class="relative flex aspect-4/3 items-center justify-center bg-surface-container"
            :class="{ 'z-10': listing.photos.length > 0 }"
        >
            <ListingPhotoSlider
                v-if="listing.photos.length > 0"
                :photos="listing.photos"
                :title="listing.title"
                :href="href"
            />
            <span
                v-else
                class="material-symbols-outlined text-[40px]! text-on-surface-variant/30"
                aria-hidden="true"
                >photo_camera</span
            >

            <!-- In RTL, start is the right side. -->
            <div
                class="pointer-events-none absolute start-3 top-3 flex max-w-40 items-center gap-1.5 rounded px-3 py-1.5 text-xs leading-tight font-semibold shadow-sm"
                :class="
                    listing.direction === 'offer'
                        ? 'bg-survey-orange text-on-primary'
                        : 'bg-ink text-sand'
                "
            >
                <span
                    class="material-symbols-outlined text-[16px]!"
                    aria-hidden="true"
                    >{{ type.icon }}</span
                >
                {{ typeLabel }}
            </div>

            <div
                class="pointer-events-none absolute end-3 top-3 flex flex-col items-end gap-1.5"
            >
                <span
                    v-if="listing.has_calibration_certificate"
                    :class="qualityBadge"
                >
                    <span
                        class="material-symbols-outlined text-[14px]!"
                        aria-hidden="true"
                        >workspace_premium</span
                    >
                    شهادة معايرة
                </span>
                <span v-if="listing.has_warranty" :class="qualityBadge">
                    <span
                        class="material-symbols-outlined text-[14px]!"
                        aria-hidden="true"
                        >verified_user</span
                    >
                    ضمان
                </span>
            </div>

            <span
                class="pointer-events-none absolute start-3 bottom-3 max-w-[calc(100%-7rem)] truncate rounded bg-surface-container-lowest/95 px-3 py-1.5 text-xs font-bold text-ink shadow-sm"
                >{{ listing.category.name_ar }}</span
            >
        </div>

        <div class="flex-1 p-4 pt-3">
            <p
                class="flex items-center gap-1.5 text-body-sm text-on-surface-variant"
            >
                <span
                    class="size-2 shrink-0 rounded-full bg-tertiary-container"
                />
                {{ type.status }}
            </p>

            <h3
                class="mt-2 line-clamp-2 text-body-lg leading-snug font-bold text-on-surface"
            >
                <!-- WHY: after:inset-0 stretches this link over the whole card. Wrapping the card in a
                     link instead would put the WhatsApp link inside another link, which is invalid HTML. -->
                <Link :href="href" class="after:absolute after:inset-0">
                    {{ listing.title }}
                </Link>
            </h3>
            <p
                v-if="equipment"
                class="mt-1 truncate font-mono text-label-code-md text-on-surface-variant"
            >
                <span dir="ltr">{{ equipment }}</span>
            </p>

            <dl>
                <div v-if="condition" :class="[row, divider]">
                    <dt :class="rowLabel">الحالة الفنية:</dt>
                    <dd class="font-semibold">{{ condition }}</dd>
                </div>
                <div v-if="accessories" :class="[row, divider]">
                    <dt :class="rowLabel">الملحقات:</dt>
                    <dd>
                        {{ accessories }}
                        <span
                            v-if="moreAccessories > 0"
                            class="font-semibold text-survey-orange"
                            dir="ltr"
                            >+{{ moreAccessories }}</span
                        >
                    </dd>
                </div>
            </dl>

            <dl :class="[row, divider, 'flex-wrap gap-y-1']">
                <div class="flex gap-1.5">
                    <dt :class="rowLabel">
                        <span
                            class="material-symbols-outlined text-[14px]!"
                            aria-hidden="true"
                            >location_on</span
                        >
                        الموقع:
                    </dt>
                    <dd>{{ listing.governorate.name_ar }}</dd>
                </div>
                <div v-if="listing.manufacture_year" class="flex gap-1.5">
                    <dt :class="rowLabel">
                        <span
                            class="material-symbols-outlined text-[14px]!"
                            aria-hidden="true"
                            >calendar_month</span
                        >
                        سنة الصنع:
                    </dt>
                    <dd class="font-mono">{{ listing.manufacture_year }}</dd>
                </div>
            </dl>
        </div>

        <div class="border-t border-outline-variant px-4 py-3">
            <!-- z-10 keeps this above the stretched card link. -->
            <a
                :href="whatsappHref"
                class="relative z-10 flex h-10 items-center justify-center gap-2 rounded bg-whatsapp-green px-4 text-body-sm font-semibold text-on-primary shadow-sm transition hover:shadow-md hover:brightness-110"
                target="_blank"
                rel="noopener noreferrer"
            >
                <WhatsAppIcon class="size-4.5 shrink-0" />
                تواصل عبر واتساب
            </a>
        </div>
    </article>
</template>
