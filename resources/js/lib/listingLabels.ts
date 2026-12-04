import type {
    ListingCondition,
    ListingDealType,
    ListingDirection,
    ListingStatus,
    ListingTrashed,
} from '@/types';

// WHY: Enum values reach the page as English strings. Labels live in one place so every screen says the same thing.
export const statusLabels: Record<ListingStatus, string> = {
    active: 'نشط',
    closed: 'مغلق',
    hidden: 'مخفي',
};

export const statusDescriptions: Record<ListingStatus, string> = {
    active: 'ظاهر للزوار في الموقع.',
    closed: 'تم إغلاق الإعلان (بيعت المعدة أو انتهى العرض).',
    hidden: 'مخفي عن الزوار بقرار الإدارة، ويتطلب سبباً.',
};

export const directionLabels: Record<ListingDirection, string> = {
    offer: 'عرض',
    request: 'طلب',
};

export const dealTypeLabels: Record<ListingDealType, string> = {
    sale: 'بيع',
    rent: 'إيجار',
};

export const conditionLabels: Record<ListingCondition, string> = {
    new: 'جديد',
    used: 'مستعمل',
    refurbished: 'مجدد',
};

export const trashedLabels: Record<ListingTrashed, string> = {
    without: 'بدون المحذوفة',
    with: 'مع المحذوفة',
    only: 'المحذوفة فقط',
};

// Worded from the equipment's side, like a newspaper ad.
const typeLabels: Record<ListingDirection, Record<ListingDealType, string>> = {
    offer: { sale: 'للبيع', rent: 'للإيجار' },
    request: { sale: 'مطلوب للشراء', rent: 'مطلوب للإيجار' },
};

export function listingTypeLabel(
    direction: ListingDirection,
    dealType: ListingDealType,
): string {
    return typeLabels[direction][dealType];
}

export type ListingTypeOption = {
    direction: ListingDirection;
    deal_type: ListingDealType;
    label: string;
};

// WHY: The visitor picks one type, but the URL and the server keep two separate fields.
export const listingTypeOptions: ListingTypeOption[] = (
    [
        ['offer', 'sale'],
        ['offer', 'rent'],
        ['request', 'sale'],
        ['request', 'rent'],
    ] as const
).map(([direction, dealType]) => ({
    direction,
    deal_type: dealType,
    label: listingTypeLabel(direction, dealType),
}));
