import type { Auth } from '@/types/auth';
import type { ImportResult } from '@/types/models';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            org: { name: string; short_name: string; logo_url: string };
            auth: Auth;
            pending_registrations: number;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: { type: 'success' | 'error' | 'info'; message: string };
            importResult?: ImportResult;
        };
    }
}
