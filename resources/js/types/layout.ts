export type BreadcrumbItem = {
    label: string;
    href?: string;
};

export type AdminNavItem = {
    key: string;
    label: string;
    icon: string;
    href: string;
    active?: boolean;
    external?: boolean;
    badge?: number | string;
    badgeVariant?: 'orange' | 'muted';
};

export type AdminNavGroup = {
    label: string;
    items: AdminNavItem[];
};

export type PublicNavItem = {
    key: string;
    label: string;
    href: string;
    active?: boolean;
};
