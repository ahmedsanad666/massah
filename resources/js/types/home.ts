// One listing card, on any public page.
export type ListingSummary = {
    public_id: string;
    slug: string;
    title: string;
    direction: 'offer' | 'request';
    deal_type: 'sale' | 'rent';
    condition: 'new' | 'used' | 'refurbished' | null;
    manufacture_year: number | null;
    whatsapp_number: string;
    has_calibration_certificate: boolean;
    has_warranty: boolean;
    model_name: string | null;
    accessories: string[];
    published_at: string | null;
    photos: string[];
    account: {
        public_id: string;
        account_type: 'individual' | 'organization';
        name: string;
    };
    category: {
        name_ar: string;
        slug: string;
        icon: string;
    };
    brand: {
        name: string;
        slug: string;
    } | null;
    governorate: {
        name_ar: string;
        slug: string;
    };
};

export type HomeCategory = {
    name_ar: string;
    name_en: string;
    slug: string;
    icon: string;
    children: { name_ar: string; slug: string }[];
};

export type HomeGovernorate = {
    name_ar: string;
    name_en: string;
    slug: string;
};

export type HomeOrganization = {
    public_id: string;
    name: string;
    slug: string;
    about: string | null;
    code: string;
    type_name: string;
    governorate_name: string;
    logo_url: string | null;
};

export type HomeStats = {
    listings_count: number;
    governorates_count: number;
    organizations_count: number;
};

export type HomePageProps = {
    latestListings: ListingSummary[];
    categories: HomeCategory[];
    governorates: HomeGovernorate[];
    verifiedOrganizations: HomeOrganization[];
    stats: HomeStats;
    metaTitle: string;
};
