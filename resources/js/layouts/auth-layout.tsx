import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { OrgLogo } from '@/components/org-logo';
import { Toaster } from '@/components/ui/toaster';

export default function AuthLayout({ children }: { children: ReactNode }) {
    const { org } = usePage().props;

    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <div className="relative hidden flex-col justify-between overflow-hidden bg-brand-950 p-10 text-white lg:flex">
                <div
                    aria-hidden
                    className="absolute inset-0 opacity-[0.07]"
                    style={{
                        backgroundImage:
                            'repeating-linear-gradient(45deg, #fff 0, #fff 1px, transparent 1px, transparent 14px)',
                    }}
                />
                <span className="relative text-lg font-semibold">
                    {org.name}
                </span>
                <div className="relative max-w-md">
                    <OrgLogo className="mb-8 size-44 drop-shadow-xl" />
                    <p className="text-3xl leading-tight font-semibold">
                        One home for the brotherhood's members, dues, and
                        records.
                    </p>
                    <p className="mt-4 text-brand-200">
                        Pay your dues online, download your certificates, and
                        keep your profile up to date.
                    </p>
                </div>
                <p className="relative text-xs text-brand-300">
                    © {new Date().getFullYear()} {org.name}
                </p>
            </div>
            <div className="flex items-center justify-center px-4 py-12 sm:px-6">
                <div className="w-full max-w-sm">
                    <OrgLogo className="mx-auto mb-8 size-24 lg:hidden" />
                    {children}
                </div>
            </div>
            <Toaster />
        </div>
    );
}
