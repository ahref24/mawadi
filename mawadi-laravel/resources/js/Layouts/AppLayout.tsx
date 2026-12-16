import {
    ArrowUpTrayIcon,
    BanknotesIcon,
    Bars3Icon,
    ChartBarIcon,
    CircleStackIcon,
    ClipboardDocumentListIcon,
    Cog6ToothIcon,
    CreditCardIcon,
    CubeIcon,
    DocumentTextIcon,
    HomeIcon,
    ScissorsIcon,
    UsersIcon,
    XMarkIcon,
} from '@heroicons/react/24/outline';
import { Link, usePage } from '@inertiajs/react';
import { ComponentType, PropsWithChildren, ReactNode, SVGProps, useState } from 'react';

type Icon = ComponentType<SVGProps<SVGSVGElement>>;

type NavItem = {
    label: string;
    icon: Icon;
    href?: string;
    active?: string;
    adminOnly?: boolean;
    soon?: boolean;
};

type NavSection = {
    title: string;
    items: NavItem[];
};

const navigation: NavSection[] = [
    {
        title: 'Operations',
        items: [
            { label: 'Dashboard', icon: HomeIcon, href: '/dashboard', active: 'dashboard' },
            { label: 'Consumers', icon: UsersIcon, href: '/consumers', active: 'consumers' },
            { label: 'Reading', icon: ClipboardDocumentListIcon, href: '/readings', active: 'readings' },
            { label: 'Billing Invoice', icon: DocumentTextIcon, href: '/billing', active: 'billing' },
            { label: 'Cashier', icon: BanknotesIcon, href: '/cashier', active: 'cashier' },
            { label: 'Disconnection', icon: ScissorsIcon, href: '/disconnections', active: 'disconnections' },
            { label: 'Adjustments', icon: Cog6ToothIcon, href: '/adjustments', active: 'adjustments', adminOnly: true },
        ],
    },
    {
        title: 'Management',
        items: [
            { label: 'Credits', icon: CreditCardIcon, href: '/credits', active: 'credits' },
            { label: 'Receivables', icon: BanknotesIcon, href: '/receivables', active: 'receivables' },
            { label: 'Tariffs', icon: CubeIcon, href: '/tariffs', active: 'tariffs' },
            { label: 'Materials', icon: CubeIcon, href: '/materials', active: 'materials' },
            { label: 'Registration Fee', icon: Cog6ToothIcon, href: '/receivables', active: 'registration' },
        ],
    },
    {
        title: 'Administration',
        items: [
            { label: 'Users', icon: UsersIcon, adminOnly: true, soon: true },
            { label: 'Imports', icon: ArrowUpTrayIcon, adminOnly: true, href: '/imports', active: 'imports' },
            { label: 'Backup', icon: CircleStackIcon, adminOnly: true, soon: true },
        ],
    },
    {
        title: 'Reports',
        items: [{ label: 'Reports', icon: ChartBarIcon, href: '/reports', active: 'reports' }],
    },
];

export default function AppLayout({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage();
    const user = page.props.auth.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const isAdmin = user.role === 'AD';

    const sidebar = (
        <div className="flex h-full flex-col bg-slate-900">
            <div className="flex h-16 items-center gap-3 border-b border-white/10 px-5">
                <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-500 font-bold text-white">
                    M
                </div>
                <div>
                    <p className="text-sm font-semibold tracking-wide text-white">
                        MAWADI
                    </p>
                    <p className="text-[11px] uppercase tracking-widest text-slate-400">
                        Water Billing
                    </p>
                </div>
            </div>

            <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                {navigation.map((section) => {
                    const items = section.items.filter(
                        (item) => !item.adminOnly || isAdmin,
                    );

                    if (items.length === 0) {
                        return null;
                    }

                    return (
                        <div key={section.title}>
                            <p className="px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500">
                                {section.title}
                            </p>
                            <ul className="mt-2 space-y-1">
                                {items.map((item) => {
                                    const Icon = item.icon;
                                    const active = item.href
                                        ? page.url.startsWith(item.href)
                                        : false;

                                    if (item.href) {
                                        return (
                                            <li key={item.label}>
                                                <Link
                                                    href={item.href}
                                                    className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm transition ${
                                                        active
                                                            ? 'bg-sky-500/15 text-white ring-1 ring-inset ring-sky-500/30'
                                                            : 'text-slate-300 hover:bg-white/5 hover:text-white'
                                                    }`}
                                                >
                                                    <Icon className="h-5 w-5 shrink-0" />
                                                    {item.label}
                                                </Link>
                                            </li>
                                        );
                                    }

                                    return (
                                        <li key={item.label}>
                                            <div className="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2 text-sm text-slate-500">
                                                <Icon className="h-5 w-5 shrink-0" />
                                                <span className="flex-1">
                                                    {item.label}
                                                </span>
                                                {item.soon && (
                                                    <span className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                                        soon
                                                    </span>
                                                )}
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>
                    );
                })}
            </nav>

            <div className="border-t border-white/10 px-5 py-4">
                <p className="text-xs text-slate-400">Phase 4 - Materials & Reports</p>
                <p className="mt-1 text-[11px] text-slate-500">
                    Laravel + Inertia + React
                </p>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen bg-slate-100">
            <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">
                {sidebar}
            </aside>

            {sidebarOpen && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div
                        className="absolute inset-0 bg-slate-900/60"
                        onClick={() => setSidebarOpen(false)}
                    />
                    <aside className="absolute inset-y-0 left-0 w-64">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(false)}
                            className="absolute right-3 top-4 z-10 rounded-md p-1 text-slate-400 hover:text-white"
                        >
                            <XMarkIcon className="h-5 w-5" />
                        </button>
                        {sidebar}
                    </aside>
                </div>
            )}

            <div className="lg:pl-64">
                <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                    <div className="flex h-16 items-center gap-4 px-4 sm:px-6 lg:px-8">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                        >
                            <Bars3Icon className="h-6 w-6" />
                        </button>

                        <div className="min-w-0 flex-1">
                            {header ?? (
                                <h1 className="truncate text-lg font-semibold text-slate-900">
                                    Dashboard
                                </h1>
                            )}
                        </div>

                        <div className="flex items-center gap-3">
                            <div className="hidden text-right sm:block">
                                <p className="text-sm font-medium text-slate-900">
                                    {user.name || user.username}
                                </p>
                                <p className="text-xs text-slate-500">
                                    {isAdmin ? 'Administrator' : 'Cashier'}
                                </p>
                            </div>
                            <Link
                                href={route('profile.edit')}
                                className="rounded-full bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300"
                            >
                                {user.username.slice(0, 2).toUpperCase()}
                            </Link>
                            <Link
                                href={route('logout')}
                                method="post"
                                as="button"
                                className="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                            >
                                Log out
                            </Link>
                        </div>
                    </div>
                </header>

                <main className="px-4 py-6 sm:px-6 lg:px-8">{children}</main>
            </div>
        </div>
    );
}
