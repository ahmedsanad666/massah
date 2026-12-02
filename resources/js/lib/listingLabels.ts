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

// "عرض بيع", "عرض إيجار", "طلب شراء", "طلب إيجار".
export function listingTypeLabel(
    direction: ListingDirection,
    dealType: ListingDealType,
): string {
    if (direction === 'request' && dealType === 'sale') {
        return 'طلب شراء';
    }

    return `${directionLabels[direction]} ${dealTypeLabels[dealType]}`;
}
