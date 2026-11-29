import { usePage } from '@inertiajs/react';

/** Returns a checker for the signed-in user's permissions (Admins pass every check). */
export function useCan(): (permission: string) => boolean {
    const { auth } = usePage().props;

    return (permission: string) =>
        auth.roles.includes('Admin') || auth.permissions.includes(permission);
}
