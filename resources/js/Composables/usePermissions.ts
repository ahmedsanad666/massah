import { usePage } from '@inertiajs/vue3';

// WHY: Hides buttons the admin cannot use. This is a convenience only: every action is still authorised on the server.
export function usePermissions() {
    const page = usePage();

    function can(permission: string): boolean {
        return page.props.auth.admin?.can[permission] === true;
    }

    return { can };
}
