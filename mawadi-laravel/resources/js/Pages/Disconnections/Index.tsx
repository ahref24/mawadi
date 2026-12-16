import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { FormEvent, useEffect, useRef, useState } from 'react';

type DisconnectRow = {
    id: number;
    account_no: string;
    name: string;
    location: string | null;
    reader_id: string | null;
    meter_id: string | null;
    bill_count: number;
    oldest_due_date: string | null;
    total_due: number;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

export default function DisconnectionsIndex({
    eligible,
    disconnected,
    zone,
    search,
    zones,
    reconnection_fee,
}: {
    eligible: Paginator<DisconnectRow>;
    disconnected: DisconnectRow[];
    zone: string;
    search: string;
    zones: string[];
    cutoff_months: number;
    reconnection_fee: number;
}) {
    const page = usePage();
    const receiptNo = page.props.flash?.receipt_no;
    const receiptOpened = useRef<string | null>(null);
    const [tendered, setTendered] = useState<Record<number, string>>({});
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        if (receiptNo && receiptOpened.current !== receiptNo) {
            receiptOpened.current = receiptNo;
            window.open(`/cashier/receipt/${receiptNo}`, '_blank');
        }
    }, [receiptNo]);

    const disconnect = (row: DisconnectRow) => {
        if (!window.confirm(`Mark ${row.account_no} disconnected?`)) {
            return;
        }

        setProcessing(true);
        router.post(`/disconnections/${row.id}/disconnect`, {}, {
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        });
    };

    const reconnect = (event: FormEvent, row: DisconnectRow) => {
        event.preventDefault();
        const value = Number(tendered[row.id] ?? '');

        if (Number.isNaN(value) || value < reconnection_fee) {
            window.alert(`Tendered amount must cover the ${peso.format(reconnection_fee)} reconnection fee.`);
            return;
        }

        if (!window.confirm(`Reconnect ${row.account_no} for ${peso.format(reconnection_fee)}?`)) {
            return;
        }

        setProcessing(true);
        router.post(
            `/disconnections/${row.id}/reconnect`,
            { tendered: value },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">Disconnections</h1>
                    <p className="text-xs text-slate-500">
                        Consumers with generated bills at least two months past
                        due, and reconnection with the ₱100 fee.
                    </p>
                </div>
            }
        >
            <Head title="Disconnections" />

            <FlashMessage className="mb-4" />

            {receiptNo && (
                <div className="mb-4 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <span>Latest receipt: {receiptNo}</span>
                    <a
                        href={`/cashier/receipt/${receiptNo}`}
                        target="_blank"
                        rel="noreferrer"
                        className="font-medium text-emerald-700 underline hover:text-emerald-900"
                    >
                        Print / reprint receipt
                    </a>
                </div>
            )}

            <section className="rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            Ready for disconnection ({eligible.total})
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            Generated bills with a due date at least two months ago.
                        </p>
                    </div>
                    <form action="/disconnections" method="get" className="flex flex-wrap items-center gap-2">
                        <select
                            name="zone"
                            defaultValue={zone}
                            className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                            <option value="">All zones</option>
                            {zones.map((option) => (
                                <option key={option} value={option}>{option}</option>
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

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Consumer</th>
                                <th className="px-4 py-3">Oldest due</th>
                                <th className="px-4 py-3 text-right">Overdue bills</th>
                                <th className="px-4 py-3 text-right">Total due</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {eligible.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">
                                            {row.account_no} — {row.name}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {row.location ?? ''} · Meter {row.meter_id ?? '—'}
                                        </p>
                                        <span className="mt-1 inline-block">
                                            <Badge tone="slate">{row.reader_id ?? 'No zone'}</Badge>
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-rose-600">{row.oldest_due_date ?? '—'}</td>
                                    <td className="px-4 py-3 text-right">{row.bill_count}</td>
                                    <td className="px-4 py-3 text-right font-semibold text-slate-900">
                                        {peso.format(row.total_due)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => disconnect(row)}
                                            className="rounded-md bg-rose-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-700 disabled:opacity-40"
                                        >
                                            Disconnect
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {eligible.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-5 py-10 text-center text-sm text-slate-500">
                                        No consumers match the disconnection rule.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={eligible} />
            </section>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Disconnected — awaiting reconnection ({disconnected.length})
                    </h2>
                    <p className="mt-1 text-xs text-slate-500">
                        Reconnection collects the {peso.format(reconnection_fee)} fee
                        and returns the bills to the cashier queue.
                    </p>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Consumer</th>
                                <th className="px-4 py-3">Oldest due</th>
                                <th className="px-4 py-3 text-right">Bills</th>
                                <th className="px-4 py-3 text-right">Total due</th>
                                <th className="px-4 py-3 text-right">Reconnection</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {disconnected.map((row) => (
                                <form key={row.id} onSubmit={(event) => reconnect(event, row)}>
                                    <tr>
                                        <td className="px-4 py-3">
                                            <p className="font-medium text-slate-900">
                                                {row.account_no} — {row.name}
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                {row.reader_id ?? 'No zone'} · Meter {row.meter_id ?? '—'}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-rose-600">{row.oldest_due_date ?? '—'}</td>
                                        <td className="px-4 py-3 text-right">{row.bill_count}</td>
                                        <td className="px-4 py-3 text-right font-semibold text-slate-900">
                                            {peso.format(row.total_due)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    placeholder="Tendered"
                                                    value={tendered[row.id] ?? ''}
                                                    onChange={(event) =>
                                                        setTendered((current) => ({
                                                            ...current,
                                                            [row.id]: event.target.value,
                                                        }))
                                                    }
                                                    className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                                />
                                                <button
                                                    type="submit"
                                                    disabled={processing}
                                                    className="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-40"
                                                >
                                                    Reconnect {peso.format(reconnection_fee)}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </form>
                            ))}
                            {disconnected.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-5 py-10 text-center text-sm text-slate-500">
                                        No consumers are currently disconnected.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </section>
        </AppLayout>
    );
}
