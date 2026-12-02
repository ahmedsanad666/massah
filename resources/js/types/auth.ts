export type AccountTypeValue = 'individual' | 'organization';

export type AccountUser = {
    public_id: string;
    email: string;
    account_type: AccountTypeValue;
};

export type AdminUser = {
    name: string;
    email: string;
    roles: string[];
    // Permission name (e.g. "listings.edit") to allowed. Only used to hide buttons; the server still authorises.
    can: Record<string, boolean>;
};

export type Auth = {
    user: AccountUser | null;
    admin: AdminUser | null;
};

export type Flash = {
    success: string | null;
    error: string | null;
};
