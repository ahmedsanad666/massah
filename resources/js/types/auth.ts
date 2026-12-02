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
};

export type Auth = {
    user: AccountUser | null;
    admin: AdminUser | null;
};

export type Flash = {
    success: string | null;
    error: string | null;
};
