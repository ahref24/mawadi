import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type BillingRow = {
    id: number;
    account_no: string | null;
    zone: string | null;
    consumer_name: string | null;
    consumer_type: string | null;
    meter_id: string | null;
    location: string | null;
    prev_reading_date: string | null;
    new_reading_date: string | null;
    prev_reading: number;
    new_reading: number;
    consume: number;
    rate: number;
    sc_discount: number;
    ft_discount: number;
    arrears: number;
    installment_balance: number;
    extra_materials: number;
    total_due: number;
    penalty: number;
    total_after_due: number;
    total_now: number;
    due_date: string | null;
    is_past_due: boolean;
    status: string;
    billed_by: string | null;
    billed_at: string | null;
};

type Summary = {
    pending: number;
    for_cashier: number;
    for_cashier_total: number;
    past_due: number;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

export default function BillingIndex({
    billings,
    status,
    zone,
    search,
    zones,
    summary,
}: {
    billings: Paginator<BillingRow>;
    status: string;
    zone: string;
    search: string;
    zones: string[];
    summary: Summary;
}) {
    const [selected, setSelected] = useState<number[]>([]);
    const [processing, setProcessing] = useState(false);

    const toggle = (id: number) => {
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    const toggleAll = () => {
        const pageIds = billings.data.map((row) => row.id);
        const allSelected = pageIds.every((id) => selected.includes(id));

        setSelected((current) =>
            allSelected
                ? current.filter((id) => !pageIds.includes(id))
                : [...new Set([...current, ...pageIds])],
        );
    };

    const generate = () => {
        if (selected.length === 0) {
            return;
        }

        if (
            !window.confirm(
                `Generate ${selected.length} bill(s)? Captured readings will move to the cashier list.`,
            )
        ) {
            return;
        }

        setProcessing(true);
        router.post(
            '/billing/generate',
            { ids: selected },
            {
                onFinish: () => {
                    setProcessing(false);
                    setSelected([]);
                },
            },
        );
    };

    const generateAllFiltered = () => {
        if (
            !window.confirm(
                'Generate all captured readings matching the current filter?',
            )
        ) {
            return;
        }

        setProcessing(true);
        router.post(
            '/billing/generate',
            { zone, search },
            {
                onFinish: () => setProcessing(false),
            },
        );
    };

    const generateOne = (id: number) => {
        if (!window.confirm('Generate this bill?')) {
            return;
        }

        setProcessing(true);
        router.post(
            '/billing/generate',
            { ids: [id] },
            {
                onFinish: () => {
                    setProcessing(false);
                    setSelected((current) =>
                        current.filter((value) => value !== id),
                    );
                },
            },
        );
    };

    const printSelected = () => {
        if (selected.length === 0) {
            return;
        }

        window.open(`/billing/batch-invoice?ids=${selected.join(',')}`, '_blank');
    };

    const printCurrentPage = () => {
        if (billings.data.length === 0) {
            return;
        }

        const ids = billings.data.map((row) => row.id).join(',');
        window.open(`/billing/batch-invoice?ids=${ids}`, '_blank');
    };

    const printFiltered = () => {
        const params = new URLSearchParams({ status, zone, search });
        window.open(`/billing/batch-invoice?${params.toString()}`, '_blank');
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Billing invoices
                    </h1>
                    <p className="text-xs text-slate-500">
                        Review captured readings, generate bills and print the
                        legacy billing statement.
                    </p>
                </div>
            }
        >
            <Head title="Billing" />

            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard
                    label="Awaiting generation"
                    value={summary.pending.toLocaleString()}
                    hint="Captured readings"
                />
                <SummaryCard
                    label="For cashier"
                    value={summary.for_cashier.toLocaleString()}
                    hint="Generated bills"
                />
                <SummaryCard
                    label="Cashier total"
                    value={peso.format(summary.for_cashier_total)}
                    hint="Including assessed penalties"
                />
                <SummaryCard
                    label="Past due"
                    value={summary.past_due.toLocaleString()}
                    hint="Generated bills beyond due date"
                    tone={summary.past_due > 0 ? 'amber' : undefined}
                />
            </div>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div className="flex gap-2">
                        <StatusTab
                            href="/billing?status=NP"
                            active={status === 'NP'}
                            label="Captured"
                        />
                        <StatusTab
                            href="/billing?status=C"
                            active={status === 'C'}
                            label="For cashier"
                        />
                        <Link
                            href="/readings"
                            className="rounded-full border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            ← Readings
                        </Link>
                    </div>

                    <form
                        action="/billing"
                        method="get"
                        className="flex flex-wrap items-center gap-2"
                    >
                        <input type="hidden" name="status" value={status} />
                        <select
                            name="zone"
                            defaultValue={zone}
                            className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                            <option value="">All zones</option>
                            {zones.map((option) => (
                                <option key={option} value={option}>
                                    {option}
                                </option>
                            ))}
                        </select>
                        <input
                            type="search"
                            name="search"
                            defaultValue={search}
                            placeholder="Account, name or meter"
                            className="w-56 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                        <button
                            type="submit"
                            className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700"
                        >
                            Filter
                        </button>
                    </form>
                </div>

                <div className="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    {status === 'NP' ? (
                        <>
                            <button
                                type="button"
                                onClick={generate}
                                disabled={selected.length === 0 || processing}
                                className="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                            >
                                Generate selected ({selected.length})
                            </button>
                            <button
                                type="button"
                                onClick={generateAllFiltered}
                                disabled={processing}
                                className="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                            >
                                Generate all filtered
                            </button>
                            <button
                                type="button"
                                onClick={printSelected}
                                disabled={selected.length === 0}
                                className="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                            >
                                Preview selected PDF
                            </button>
                        </>
                    ) : (
                        <>
                            <button
                                type="button"
                                onClick={printSelected}
                                disabled={selected.length === 0}
                                className="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                            >
                                Print selected ({selected.length})
                            </button>
                            <button
                                type="button"
                                onClick={printCurrentPage}
                                disabled={billings.data.length === 0}
                                className="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                            >
                                Print current page ({billings.data.length})
                            </button>
                            <button
                                type="button"
                                onClick={printFiltered}
                                className="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                            >
                                Print all filtered
                            </button>
                            <span className="text-xs text-slate-500">
                                Up to 300 bills per batch; print per page or
                                narrow the search for larger runs.
                            </span>
                        </>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">
                                    <input
                                        type="checkbox"
                                        checked={
                                            billings.data.length > 0 &&
                                            billings.data.every((row) =>
                                                selected.includes(row.id),
                                            )
                                        }
                                        onChange={toggleAll}
                                        className="rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                    />
                                </th>
                                <th className="px-4 py-3">Account</th>
                                <th className="px-4 py-3">Reading</th>
                                <th className="px-4 py-3 text-right">Used</th>
                                <th className="px-4 py-3 text-right">Current</th>
                                <th className="px-4 py-3 text-right">
                                    Discounts
                                </th>
                                <th className="px-4 py-3 text-right">
                                    Balances
                                </th>
                                <th className="px-4 py-3 text-right">Total due</th>
                                <th className="px-4 py-3">Due date</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {billings.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <input
                                            type="checkbox"
                                            checked={selected.includes(row.id)}
                                            onChange={() => toggle(row.id)}
                                            className="rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                        />
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">
                                            {row.account_no}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {row.consumer_name}
                                        </p>
                                        <div className="mt-1 flex flex-wrap gap-1">
                                            <Badge tone="slate">
                                                {row.zone ?? 'No zone'}
                                            </Badge>
                                            <Badge tone="sky">
                                                {row.consumer_type ?? 'Type'}
                                            </Badge>
                                            {row.is_past_due && (
                                                <Badge tone="rose">Past due</Badge>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">
                                        <p>
                                            {row.prev_reading_date ?? '—'} →{' '}
                                            {row.new_reading_date ?? '—'}
                                        </p>
                                        <p className="font-mono text-slate-900">
                                            {row.prev_reading.toFixed(2)} →{' '}
                                            {row.new_reading.toFixed(2)}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-right font-medium text-slate-900">
                                        {row.consume.toFixed(2)}
                                    </td>
                                    <td className="px-4 py-3 text-right text-slate-700">
                                        {peso.format(row.rate)}
                                    </td>
                                    <td className="px-4 py-3 text-right text-xs text-slate-600">
                                        <p>SC {peso.format(row.sc_discount)}</p>
                                        <p>FT {peso.format(row.ft_discount)}</p>
                                    </td>
                                    <td className="px-4 py-3 text-right text-xs text-slate-600">
                                        <p>Arrears {peso.format(row.arrears)}</p>
                                        <p>
                                            Inst. {peso.format(row.installment_balance)}
                                        </p>
                                        {row.extra_materials > 0 && (
                                            <p>
                                                Materials{' '}
                                                {peso.format(row.extra_materials)}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <p className="font-semibold text-slate-900">
                                            {peso.format(row.total_due)}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            After due{' '}
                                            {peso.format(row.total_after_due)}
                                        </p>
                                        {row.status === 'C' &&
                                            row.total_now !== row.total_due && (
                                                <p className="text-xs font-medium text-rose-600">
                                                    Now {peso.format(row.total_now)}
                                                </p>
                                            )}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">
                                        <p>{row.due_date ?? '—'}</p>
                                        {row.status === 'C' && (
                                            <p className="mt-1 text-slate-400">
                                                {row.billed_by}
                                            </p>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right">
                                        {row.status === 'NP' ? (
                                            <button
                                                type="button"
                                                onClick={() => generateOne(row.id)}
                                                className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                            >
                                                Generate
                                            </button>
                                        ) : (
                                            <a
                                                href={`/billing/${row.id}/invoice`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                            >
                                                Invoice PDF
                                            </a>
                                        )}
                                    </td>
                                </tr>
                            ))}

                            {billings.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={10}
                                        className="px-5 py-10 text-center text-sm text-slate-500"
                                    >
                                        No bills match this filter.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={billings} />
            </section>
        </AppLayout>
    );
}

function StatusTab({
    href,
    active,
    label,
}: {
    href: string;
    active: boolean;
    label: string;
}) {
    return (
        <Link
            href={href}
            className={`rounded-full px-3 py-1.5 text-sm font-medium ${
                active
                    ? 'bg-slate-900 text-white'
                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
            }`}
        >
            {label}
        </Link>
    );
}

function SummaryCard({
    label,
    value,
    hint,
    tone,
}: {
    label: string;
    value: string;
    hint: string;
    tone?: 'amber';
}) {
    return (
        <div
            className={`rounded-xl border bg-white p-5 ${
                tone === 'amber' ? 'border-amber-200' : 'border-slate-200'
            }`}
        >
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                {label}
            </p>
            <p
                className={`mt-2 text-xl font-semibold ${
                    tone === 'amber' ? 'text-amber-700' : 'text-slate-900'
                }`}
            >
                {value}
            </p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
