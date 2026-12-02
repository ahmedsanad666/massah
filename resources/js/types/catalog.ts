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
