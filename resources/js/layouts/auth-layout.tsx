import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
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
                <div className="relative flex items-center gap-3">
                    <div className="flex size-10 items-center justify-center rounded-lg bg-white/10 font-bold">
                        {org.short_name.slice(0, 3)}
                    </div>
                    <span className="text-lg font-semibold">{org.name}</span>
                </div>
                <div className="relative max-w-md">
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
                <div className="w-full max-w-sm">{children}</div>
            </div>
            <Toaster />
        </div>
    );
}
