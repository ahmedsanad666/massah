// One node of the admin category tree (matches CategoryQueryService::listForAdmin()).
export type CategoryNode = {
    id: number;
    slug: string;
    name_ar: string;
    name_en: string;
    parent_id: number | null;
    sort_order: number;
    is_active: boolean;
    icon: string;
    listings_count: number;
    children: CategoryNode[];
};

// A tree node flattened for table rows.
export type CategoryRow = {
    node: CategoryNode;
    depth: number;
    hasChildren: boolean;
    expanded: boolean;
};

// Payload the drawer sends to POST /admin/categories and PUT /admin/categories/{slug}.
export type CategoryFormData = {
    name_ar: string;
    name_en: string;
    parent_id: number | null;
    sort_order: number;
    is_active: boolean;
    icon: string;
};

export type CategoryParentOption = {
    id: number;
    label: string;
    depth: number;
};

// One row of the admin brands table (matches BrandQueryService::listForAdmin()).
export type BrandItem = {
    id: number;
    slug: string;
    name: string;
    is_active: boolean;
    listings_count: number;
};

// Payload the drawer sends to POST /admin/brands and PUT /admin/brands/{slug}.
export type BrandFormData = {
    name: string;
    is_active: boolean;
};

// One row of the admin models table (matches ModelQueryService::listForAdmin()).
export type EquipmentModelItem = {
    id: number;
    slug: string;
    name: string;
    is_active: boolean;
    brand_id: number;
    brand_name: string;
    category_id: number;
    category_name: string;
    listings_count: number;
};

// Payload the drawer sends to POST /admin/models and PUT /admin/models/{slug}.
export type EquipmentModelFormData = {
    brand_id: number | '';
    category_id: number | '';
    name: string;
    is_active: boolean;
};

// Selects for the models drawer (matches ModelQueryService::formOptions()).
export type EquipmentModelOptions = {
    brands: { id: number; name: string }[];
    categories: CategoryParentOption[];
};

// One row of the admin accessories table (matches AccessoryQueryService::listForAdmin()).
export type AccessoryItem = {
    id: number;
    slug: string;
    name_ar: string;
    name_en: string;
    sort_order: number;
    is_active: boolean;
    listings_count: number;
};

// Payload the drawer sends to POST /admin/accessories and PUT /admin/accessories/{slug}.
export type AccessoryFormData = {
    name_ar: string;
    name_en: string;
    sort_order: number;
    is_active: boolean;
};

export type CalibrationCenterItem = {
    public_id: string;
    slug: string;
    name_ar: string;
    name_en: string;
    governorate_id: number;
    governorate_name: string;
    address: string | null;
    phone: string | null;
    whatsapp_number: string | null;
    website_url: string | null;
    is_iso_17025: boolean;
    iso_accreditation_number: string | null;
    is_active: boolean;
    sort_order: number;
    logo_url: string | null;
};

export type CalibrationCenterOptions = {
    governorates: { id: number; name_ar: string; name_en: string }[];
};

export type GovernorateItem = {
    id: number;
    name_ar: string;
    name_en: string;
    slug: string;
    is_active: boolean;
    listings_count: number;
};

export type GovernorateFormData = {
    name_ar: string;
    name_en: string;
    is_active: boolean;
};

export type CalibrationCenterFormData = {
    name_ar: string;
    name_en: string;
    governorate_id: number | '';
    address: string;
    phone: string;
    whatsapp_number: string;
    website_url: string;
    is_iso_17025: boolean;
    iso_accreditation_number: string;
    is_active: boolean;
    sort_order: number;
    logo: File | null;
    remove_logo: boolean;
};
