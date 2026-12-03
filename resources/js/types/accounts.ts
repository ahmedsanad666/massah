export type AccountTypeName = 'individual' | 'organization';

export type AccountListItem = {
    public_id: string;
    display_name: string;
    email: string;
    account_type: AccountTypeName;
    governorate_name: string | null;
    is_active: boolean;
    verified_at: string | null;
    email_verified_at: string | null;
    listings_count: number;
};

export type AccountDetail = AccountListItem & {
    professional_title: string | null;
    organization_type_name: string | null;
    about: string | null;
    whatsapp_number: string | null;
    address_text: string | null;
    website_url: string | null;
    last_login_at: string | null;
    created_at: string | null;
    verified_by_name: string | null;
};

export type AccountFilters = {
    search?: string;
    account_type?: AccountTypeName;
    verified?: 'yes' | 'no';
    active?: 'active' | 'inactive';
};

export type AccountFilterState = {
    search: string;
    account_type: AccountTypeName | '';
    verified: 'yes' | 'no' | '';
    active: 'active' | 'inactive' | '';
};

// One row of the admin organization-types table.
export type OrganizationTypeItem = {
    slug: string;
    name_ar: string;
    name_en: string;
    is_active: boolean;
    profiles_count: number;
};

// Payload the drawer sends to POST and PUT /admin/organization-types.
export type OrganizationTypeFormData = {
    name_ar: string;
    name_en: string;
    is_active: boolean;
};
