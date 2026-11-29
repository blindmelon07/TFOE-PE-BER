import { createInertiaApp } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PortalLayout from '@/layouts/portal-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name, page) => {
        if (name.startsWith('auth/')) {
            return AuthLayout;
        }

        const isStaff = Boolean(
            (page?.props as { auth?: { is_staff?: boolean } } | undefined)?.auth
                ?.is_staff,
        );

        if (
            name.startsWith('portal/') ||
            (name === 'settings/profile' && !isStaff)
        ) {
            return PortalLayout;
        }

        if (
            name.startsWith('verify/') ||
            name === 'welcome' ||
            name === 'error-page'
        ) {
            return null;
        }

        return AppLayout;
    },
    progress: {
        color: '#b83a2b',
    },
});
