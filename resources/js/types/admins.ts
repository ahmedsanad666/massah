export type AdminListItem = {
    public_id: string;
    name: string;
    email: string;
    is_active: boolean;
    roles: string[];
    last_login_at: string | null;
    created_at: string | null;
};

export type AdminRoleOption = {
    name: string;
    is_locked: boolean;
};

export type AdminFormData = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    is_active: boolean;
    roles: string[];
};

export type RoleListItem = {
    name: string;
    is_locked: boolean;
    admins_count: number;
    permissions: string[];
};

export type PermissionChoice = {
    name: string;
    label: string;
};

export type PermissionGroup = {
    key: string;
    label: string;
    permissions: PermissionChoice[];
};

export type RoleFormData = {
    name: string;
    permissions: string[];
};
