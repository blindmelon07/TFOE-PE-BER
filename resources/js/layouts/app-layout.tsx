import { Link, usePage } from '@inertiajs/react';
import type { ComponentType, ReactNode, SVGProps } from 'react';
import { useState } from 'react';
import {
    BuildingIcon,
    CakeIcon,
    CalendarIcon,
    ChartIcon,
    CogIcon,
    FileIcon,
    HomeIcon,
    KeyIcon,
    LogoutIcon,
    MapIcon,
    MegaphoneIcon,
    MenuIcon,
    ReceiptIcon,
    ShieldIcon,
    TagIcon,
    TransferIcon,
    UserIcon,
    UsersIcon,
    WalletIcon,
} from '@/components/icons';
import { OrgLogo } from '@/components/org-logo';
import { Toaster } from '@/components/ui/toaster';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { index as announcements } from '@/routes/announcements';
import { index as auditLogs } from '@/routes/audit-logs';
import { index as billings } from '@/routes/billings';
import { index as celebrations } from '@/routes/celebrations';
import { index as chapters } from '@/routes/chapters';
import { index as districts } from '@/routes/districts';
import { index as documents } from '@/routes/documents';
import { index as feeTypes } from '@/routes/fee-types';
import { index as letters } from '@/routes/letters';
import { index as meetings } from '@/routes/meetings';
import { index as members } from '@/routes/members';
import { index as payments } from '@/routes/payments';
import { index as portalAccounts } from '@/routes/portal-accounts';
import { dashboard as portalDashboard } from '@/routes/portal';
import { edit as profileEdit } from '@/routes/profile';
import { index as registrations } from '@/routes/registrations';
import { index as remittances } from '@/routes/remittances';
import { index as reports } from '@/routes/reports';
import { index as transfers } from '@/routes/transfers';
import { edit as settingsEdit } from '@/routes/settings';
import { index as users } from '@/routes/users';

type NavItem = {
    label: string;
    href: string;
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    permission?: string;
};

type NavGroup = { label: string; items: NavItem[] };

const groups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            {
                label: 'Dashboard',
                href: dashboard.url(),
                icon: HomeIcon,
                permission: 'dashboard.view',
            },
        ],
    },
    {
        label: 'Membership',
        items: [
            {
                label: 'Members',
                href: members.url(),
                icon: UsersIcon,
                permission: 'members.view',
            },
            {
                label: 'Registrations',
                href: registrations.url(),
                icon: UserIcon,
                permission: 'members.manage',
            },
            {
                label: 'Portal accounts',
                href: portalAccounts.url(),
                icon: KeyIcon,
                permission: 'members.manage',
            },
            {
                label: 'Letters of Intent',
                href: letters.url(),
                icon: FileIcon,
                permission: 'members.view',
            },
            {
                label: 'Announcements',
                href: announcements.url(),
                icon: MegaphoneIcon,
                permission: 'dashboard.view',
            },
            {
                label: 'Meetings',
                href: meetings.url(),
                icon: CalendarIcon,
                permission: 'members.view',
            },
            {
                label: 'Birthdays',
                href: celebrations.url(),
                icon: CakeIcon,
                permission: 'members.view',
            },
            {
                label: 'Transfers',
                href: transfers.url(),
                icon: TransferIcon,
                permission: 'members.view',
            },
            {
                label: 'Districts',
                href: districts.url(),
                icon: MapIcon,
                permission: 'chapters.manage',
            },
            {
                label: 'Clubs',
                href: chapters.url(),
                icon: BuildingIcon,
                permission: 'chapters.manage',
            },
        ],
    },
    {
        label: 'Finance',
        items: [
            {
                label: 'Billings',
                href: billings.url(),
                icon: ReceiptIcon,
                permission: 'billings.view',
            },
            {
                label: 'Payments',
                href: payments.url(),
                icon: WalletIcon,
                permission: 'payments.view',
            },
            {
                label: 'Remittances',
                href: remittances.url(),
                icon: TransferIcon,
                permission: 'remittances.view',
            },
            {
                label: 'Fee Types',
                href: feeTypes.url(),
                icon: TagIcon,
                permission: 'fee-types.manage',
            },
        ],
    },
    {
        label: 'Records',
        items: [
            {
                label: 'Documents',
                href: documents.url(),
                icon: FileIcon,
                permission: 'documents.view',
            },
            {
                label: 'Reports',
                href: reports.url(),
                icon: ChartIcon,
                permission: 'reports.view',
            },
            {
                label: 'Audit Trail',
                href: auditLogs.url(),
                icon: ShieldIcon,
                permission: 'audit.view',
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                label: 'Users & Roles',
                href: users.url(),
                icon: KeyIcon,
                permission: 'users.manage',
            },
            {
                label: 'Settings',
                href: settingsEdit.url(),
                icon: CogIcon,
                permission: 'settings.manage',
            },
        ],
    },
];

export default function AppLayout({ children }: { children: ReactNode }) {
    const { auth, org, pending_registrations } = usePage().props;
    const { url } = usePage();
    const can = useCan();
    const [mobileOpen, setMobileOpen] = useState(false);

    const isActive = (href: string) => {
        const path = new URL(href, window.location.origin).pathname;

        return (
            url === path ||
            url.startsWith(`${path}/`) ||
            url.startsWith(`${path}?`)
        );
    };

    const sidebar = (
        <div className="flex h-full flex-col">
            <div className="flex h-16 items-center gap-3 border-b border-white/10 px-5">
                <OrgLogo className="size-11" />
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-white">
                        {org.short_name}
                    </p>
                    <p className="truncate text-xs text-brand-200">
                        Member Management
                    </p>
                </div>
            </div>
            <nav className="flex-1 overflow-y-auto px-3 py-4">
                {groups.map((group) => {
                    const items = group.items.filter(
                        (item) => !item.permission || can(item.permission),
                    );

                    if (items.length === 0) {
                        return null;
                    }

                    return (
                        <div key={group.label} className="mb-5">
                            <p className="mb-1 px-3 text-[11px] font-semibold tracking-wider text-brand-300/80 uppercase">
                                {group.label}
                            </p>
                            {items.map((item) => (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={() => setMobileOpen(false)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                        isActive(item.href)
                                            ? 'bg-white/12 text-white'
                                            : 'text-brand-100/80 hover:bg-white/6 hover:text-white',
                                    )}
                                >
                                    <item.icon className="size-[18px]" />
                                    {item.label}
                                    {item.href === registrations.url() &&
                                        pending_registrations > 0 && (
                                            <span className="ml-auto rounded-full bg-amber-400 px-2 text-xs font-semibold text-brand-950 tabular-nums">
                                                {pending_registrations}
                                                <span className="sr-only">
                                                    {' '}
                                                    waiting for approval
                                                </span>
                                            </span>
                                        )}
                                </Link>
                            ))}
                        </div>
                    );
                })}
                {auth.member_id && (
                    <Link
                        href={portalDashboard.url()}
                        className="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-brand-100/80 hover:bg-white/6 hover:text-white"
                    >
                        <UserIcon className="size-[18px]" />
                        My member portal
                    </Link>
                )}
            </nav>
            <div className="border-t border-white/10 p-3">
                <Link
                    href={profileEdit.url()}
                    className="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-white/6"
                >
                    <div className="flex size-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
                        {auth.user?.name.charAt(0)}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-white">
                            {auth.user?.name}
                        </p>
                        <p className="truncate text-xs text-brand-200">
                            {auth.roles.join(', ')}
                        </p>
                        {auth.jurisdiction && (
                            <p className="truncate text-xs text-brand-200/80">
                                {auth.jurisdiction}
                            </p>
                        )}
                    </div>
                </Link>
                <Link
                    href={logout.url()}
                    method="post"
                    as="button"
                    className="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-brand-100/80 hover:bg-white/6 hover:text-white"
                >
                    <LogoutIcon className="size-[18px]" />
                    Sign out
                </Link>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen">
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 bg-brand-950 lg:block print:hidden">
                {sidebar}
            </aside>

            {mobileOpen && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div
                        className="absolute inset-0 bg-black/50"
                        onClick={() => setMobileOpen(false)}
                    />
                    <aside className="absolute inset-y-0 left-0 w-72 bg-brand-950 shadow-xl">
                        {sidebar}
                    </aside>
                </div>
            )}

            <div className="lg:pl-64 print:pl-0">
                <header className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-surface/90 px-4 backdrop-blur lg:hidden print:hidden">
                    <button
                        type="button"
                        className="rounded-md p-1.5 text-fg-muted hover:bg-surface-muted"
                        onClick={() => setMobileOpen(true)}
                        aria-label="Open navigation"
                    >
                        <MenuIcon className="size-5" />
                    </button>
                    <span className="text-sm font-semibold">{org.name}</span>
                </header>
                <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    {children}
                </main>
            </div>
            <Toaster />
        </div>
    );
}
