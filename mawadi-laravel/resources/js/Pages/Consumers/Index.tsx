import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps, Paginator } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type ConsumerRow = {
    id: number;
    account_no: string;
    name: string;
    consumer_type: string;
    location: string | null;
    reader_id: string | null;
    meter_id: string | null;
    has_senior_discount: boolean;
    has_franchise_discount: boolean;
    is_registered: boolean;
    is_active: boolean;
};

type Filters = {
    search: string;
    zone: string;
    type: string;
    status: string;
};

const typeTone: Record<string, 'sky' | 'violet' | 'amber'> = {
    Residential: 'sky',
    Commercial: 'violet',
    Government: 'amber',
};

export default function ConsumersIndex({
    consumers,
    filters,
    zones,
    types,
}: {
    consumers: Paginator<ConsumerRow>;
    filters: Filters;
    zones: string[];
    types: string[];
}) {
    const { auth } = usePage<PageProps>().props;
    const isAdmin = auth.user.role === 'AD';
    const [form, setForm] = useState<Filters>(filters);

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get('/consumers', form, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        const cleared = { search: '', zone: '', type: '', status: '' };
        setForm(cleared);
        router.get('/consumers', {}, { preserveState: true, replace: true });
    };

    const toggle = (consumer: ConsumerRow) => {
        router.patch(
            `/consumers/${consumer.id}/toggle`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-lg font-semibold text-slate-900">
                            Consumers
                        </h1>
                        <p className="text-xs text-slate-500">
                            {consumers.total.toLocaleString()} service accounts
                            across {zones.length} zones.
                        </p>
                    </div>

                    {isAdmin && (
                        <Link
                            href="/consumers/create"
                            className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                        >
                            New consumer
                        </Link>
                    )}
                </div>
            }
        >
            <Head title="Consumers" />

            <FlashMessage className="mb-4" />

            <section className="rounded-xl border border-slate-200 bg-white">
                <form
                    onSubmit={applyFilters}
                    className="grid gap-3 border-b border-slate-200 p-5 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <input
                        type="search"
                        value={form.search}
                        onChange={(event) =>
                            setForm({ ...form, search: event.target.value })
                        }
                        placeholder="Account no, name or meter"
                        className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500 lg:col-span-2"
                    />

                    <select
                        value={form.zone}
                        onChange={(event) =>
                            setForm({ ...form, zone: event.target.value })
                        }
                        className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    >
                        <option value="">All zones</option>
                        {zones.map((zone) => (
                            <option key={zone} value={zone}>
                                {zone}
                            </option>
                        ))}
                    </select>

                    <select
                        value={form.type}
                        onChange={(event) =>
                            setForm({ ...form, type: event.target.value })
                        }
                        className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    >
                        <option value="">All types</option>
                        {types.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>

                    <div className="flex gap-2">
                        <select
                            value={form.status}
                            onChange={(event) =>
                                setForm({ ...form, status: event.target.value })
                            }
                            className="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                            <option value="">Any status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <button
                            type="submit"
                            className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700"
                        >
                            Filter
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                        >
                            Clear
                        </button>
                    </div>
                </form>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Account</th>
                                <th className="px-5 py-3">Consumer</th>
                                <th className="px-5 py-3">Type</th>
                                <th className="px-5 py-3">Zone</th>
                                <th className="px-5 py-3">Meter</th>
                                <th className="px-5 py-3">Discounts</th>
                                <th className="px-5 py-3">Status</th>
                                <th className="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {consumers.data.map((consumer) => (
                                <tr key={consumer.id} className="hover:bg-slate-50">
                                    <td className="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-700">
                                        {consumer.account_no}
                                    </td>
                                    <td className="px-5 py-3">
                                        <Link
                                            href={`/consumers/${consumer.id}`}
                                            className="font-medium text-slate-900 hover:text-sky-600"
                                        >
                                            {consumer.name}
                                        </Link>
                                        <p className="text-xs text-slate-500">
                                            {consumer.location ?? 'No address'}
                                        </p>
                                    </td>
                                    <td className="px-5 py-3">
                                        <Badge
                                            tone={
                                                typeTone[consumer.consumer_type] ??
                                                'slate'
                                            }
                                        >
                                            {consumer.consumer_type}
                                        </Badge>
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {consumer.reader_id ?? '—'}
                                    </td>
                                    <td className="px-5 py-3 font-mono text-xs text-slate-600">
                                        {consumer.meter_id ?? '—'}
                                    </td>
                                    <td className="px-5 py-3">
                                        <div className="flex flex-wrap gap-1">
                                            {consumer.has_senior_discount && (
                                                <Badge tone="emerald">Senior</Badge>
                                            )}
                                            {consumer.has_franchise_discount && (
                                                <Badge tone="sky">Franchise</Badge>
                                            )}
                                            {!consumer.has_senior_discount &&
                                                !consumer.has_franchise_discount && (
                                                    <span className="text-xs text-slate-400">
                                                        None
                                                    </span>
                                                )}
                                        </div>
                                    </td>
                                    <td className="px-5 py-3">
                                        <Badge
                                            tone={
                                                consumer.is_active
                                                    ? 'emerald'
                                                    : 'rose'
                                            }
                                        >
                                            {consumer.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                        </Badge>
                                        {!consumer.is_registered && (
                                            <span className="ml-1 text-[11px] text-amber-600">
                                                unregistered
                                            </span>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-right">
                                        <Link
                                            href={`/consumers/${consumer.id}`}
                                            className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                        >
                                            View
                                        </Link>
                                        {isAdmin && (
                                            <>
                                                <Link
                                                    href={`/consumers/${consumer.id}/edit`}
                                                    className="ml-3 text-xs font-medium text-slate-600 hover:text-slate-900"
                                                >
                                                    Edit
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() => toggle(consumer)}
                                                    className="ml-3 text-xs font-medium text-rose-600 hover:text-rose-700"
                                                >
                                                    {consumer.is_active
                                                        ? 'Deactivate'
                                                        : 'Activate'}
                                                </button>
                                            </>
                                        )}
                                    </td>
                                </tr>
                            ))}

                            {consumers.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-5 py-10 text-center text-sm text-slate-500"
                                    >
                                        No consumers match the current filters.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={consumers} />
            </section>
        </AppLayout>
    );
}
