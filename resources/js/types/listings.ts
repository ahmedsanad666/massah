export type ListingStatus = 'active' | 'closed' | 'hidden';
export type ListingDirection = 'offer' | 'request';
export type ListingDealType = 'sale' | 'rent';
export type ListingCondition = 'new' | 'used' | 'refurbished';
export type ListingTrashed = 'without' | 'with' | 'only';

// One photo of a listing (matches ListingResource). The photo is identified by its uuid, never an internal id.
export type ListingPhoto = {
    uuid: string;
    name: string;
    size: number;
    url: string;
    thumb_url: string;
    position: number;
};

// One accessory on a listing, with the quantity from the pivot table.
export type ListingAccessory = {
    id: number;
    name_ar: string;
    name_en: string;
    quantity: number;
};

// One row of the admin listings table (matches ListingResource).
export type ListingItem = {
    public_id: string;
    slug: string;
    title: string;
    // Display name: the catalog model when set, otherwise the free-text "other".
    model_name: string | null;
    model_id: number | null;
    model_other: string | null;
    // Present only for admins who can view listings; never part of a public response.
    serial_number?: string | null;
    has_calibration_certificate: boolean;
    has_warranty: boolean;
    // Loaded on the edit page only.
    accessories?: ListingAccessory[];
    description: string | null;
    seo_description: string | null;
    direction: ListingDirection;
    deal_type: ListingDealType;
    condition: ListingCondition | null;
    manufacture_year: number | null;
    whatsapp_number: string;
    status: ListingStatus;
    moderation_note: string | null;
    category_id: number;
    category_name: string;
    brand_id: number | null;
    brand_name: string | null;
    governorate_id: number;
    governorate_name: string;
    account: {
        public_id: string;
        display_name: string;
        email: string;
    };
    cover_thumb_url: string | null;
    photos: ListingPhoto[];
    published_at: string | null;
    content_updated_at: string | null;
    created_at: string | null;
    deleted_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

// Laravel's paginated resource collection: `{ data, links, meta }`.
export type PaginatedResource<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        to: number | null;
        last_page: number;
        per_page: number;
        total: number;
        links: PaginationLink[];
    };
};

export type ListingCategoryOption = {
    id: number;
    label: string;
    depth: number;
};

export type ListingOptions = {
    categories: ListingCategoryOption[];
    brands: { id: number; name: string }[];
    models: {
        id: number;
        name: string;
        brand_id: number;
        category_id: number;
    }[];
    accessories: { id: number; name_ar: string; name_en: string }[];
    governorates: { id: number; name_ar: string; name_en: string }[];
    directions: ListingDirection[];
    deal_types: ListingDealType[];
    conditions: ListingCondition[];
    statuses: ListingStatus[];
    trashed: ListingTrashed[];
};

// Active filters echoed back by the server (ListingFiltersData::toQuery()). Missing key = not filtered.
export type ListingFilters = {
    search?: string;
    status?: ListingStatus;
    direction?: ListingDirection;
    deal_type?: ListingDealType;
    category_id?: number;
    brand_id?: number;
    governorate_id?: number;
    trashed?: Exclude<ListingTrashed, 'without'>;
};

// The filter form's local state. Empty string = "all".
export type ListingFilterState = {
    search: string;
    status: ListingStatus | '';
    direction: ListingDirection | '';
    deal_type: ListingDealType | '';
    category_id: number | '';
    brand_id: number | '';
    governorate_id: number | '';
    trashed: ListingTrashed;
};

// One row of the owner picker (ListingQueryService::searchAccounts). Only the public id is exposed.
export type ListingAccountOption = {
    public_id: string;
    display_name: string;
    email: string;
    account_type: 'individual' | 'organization';
};

// The create/edit form's state. Empty string = "not chosen yet"; the server turns it into null.
// `account_public_id`, `status` and `photos` only exist on create (UpdateListingRequest drops them).
export type ListingFormData = {
    account_public_id: string;
    status: ListingStatus;
    direction: ListingDirection | '';
    deal_type: ListingDealType | '';
    category_id: number | '';
    brand_id: number | '';
    model_id: number | '';
    model_other: string;
    serial_number: string;
    title: string;
    description: string;
    seo_description: string;
    condition: ListingCondition | '';
    manufacture_year: number | '';
    has_calibration_certificate: boolean;
    has_warranty: boolean;
    governorate_id: number | '';
    whatsapp_number: string;
    accessories: { id: number; quantity: number }[];
    photos: File[];
};

// A photo picked on the create page. It lives only in the browser until the form is saved.
export type StagedPhoto = {
    id: string;
    file: File;
    previewUrl: string;
};

// A photo being uploaded on the edit page (one request per file).
export type UploadingPhoto = {
    id: string;
    name: string;
    previewUrl: string;
    progress: number;
    error: string | null;
};
