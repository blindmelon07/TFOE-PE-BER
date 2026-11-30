import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { LogoutIcon, MenuIcon } from '@/components/icons';
import { OrgLogo } from '@/components/org-logo';
import { Toaster } from '@/components/ui/toaster';
import { cn } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { dashboard as portalDashboard, statement } from '@/routes/portal';
import { index as portalAnnouncements } from '@/routes/portal/announcements';
import { index as portalBillings } from '@/routes/portal/billings';
import { index as portalDocuments } from '@/routes/portal/documents';
import { index as portalPayments } from '@/routes/portal/payments';
import { show as portalProfile } from '@/routes/portal/profile';
import { edit as accountEdit } from '@/routes/profile';

const items = [
    { label: 'Home', href: portalDashboard.url() },
    { label: 'Announcements', href: portalAnnouncements.url() },
    { label: 'Dues & Payments', href: portalBillings.url() },
    { label: 'Payment History', href: portalPayments.url() },
    { label: 'Statement', href: statement.url() },
    { label: 'Documents', href: portalDocuments.url() },
    { label: 'My Profile', href: portalProfile.url() },
];

export default function PortalLayout({ children }: { children: ReactNode }) {
    const { auth, org } = usePage().props;
    const { url } = usePage();
    const [open, setOpen] = useState(false);

    const isActive = (href: string) => {
        const path = new URL(href, window.location.origin).pathname;

        return path === '/portal' ? url === '/portal' : url.startsWith(path);
    };

    return (
        <div className="min-h-screen">
            <header className="border-b border-brand-900 bg-brand-950 text-white">
                <div className="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 sm:px-6">
                    <Link
                        href={portalDashboard.url()}
                        className="flex items-center gap-3"
                    >
                        <OrgLogo className="size-11" />
                        <div className="hidden sm:block">
                            <p className="text-sm font-semibold whitespace-nowrap">
                                {org.name}
                            </p>
                            <p className="text-xs text-brand-200">
                                Member Portal
                            </p>
                        </div>
                    </Link>
                    <nav className="hidden flex-1 items-center gap-1 lg:flex">
                        {items.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap',
                                    isActive(item.href)
                                        ? 'bg-white/12 text-white'
                                        : 'text-brand-100/80 hover:text-white',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="ml-auto flex items-center gap-2">
                        {auth.is_staff && (
                            <Link
                                href={dashboard.url()}
                                className="hidden rounded-md px-3 py-2 text-xs font-medium text-brand-100 hover:bg-white/10 sm:block"
                            >
                                Officer back office
                            </Link>
                        )}
                        <Link
                            href={accountEdit.url()}
                            className="hidden text-sm whitespace-nowrap text-brand-100 hover:text-white sm:block"
                        >
                            {auth.user?.name}
                        </Link>
                        <Link
                            href={logout.url()}
                            method="post"
                            as="button"
                            className="rounded-md p-2 text-brand-100 hover:bg-white/10"
                            aria-label="Sign out"
                        >
                            <LogoutIcon className="size-5" />
                        </Link>
                        <button
                            type="button"
                            className="rounded-md p-2 text-brand-100 hover:bg-white/10 lg:hidden"
                            onClick={() => setOpen(!open)}
                            aria-label="Toggle navigation"
                        >
                            <MenuIcon className="size-5" />
                        </button>
                    </div>
                </div>
                {open && (
                    <nav className="flex flex-col gap-1 border-t border-white/10 px-4 py-3 lg:hidden">
                        {items.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setOpen(false)}
                                className={cn(
                                    'rounded-md px-3 py-2 text-sm',
                                    isActive(item.href)
                                        ? 'bg-white/12 text-white'
                                        : 'text-brand-100/80',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                )}
            </header>
            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
                {children}
            </main>
            <Toaster />
        </div>
    );
}
