import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head } from '@inertiajs/react';

type CollectionRow = {
    id: number;
    receipt_no: string;
    account_no: string | null;
    client_name: string | null;
    payment_status: string | null;
    amount: number;
    tendered_amount: number | null;
    change_amount: number | null;
    collected_by: string | null;
    paid_at: string | null;
};

type OutstandingRow = {
    id: number;
    account_no: string;
    name: string;
    reader_id: string | null;
    meter_id: string | null;
    bills_count: number;
    bills_total: number;
    oldest_due_date: string | null;
    is_disconnected: boolean;
    receivables_total: number;
    deferred_total: number;
    grand_total: number;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

const inputClass =
    'rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500';

const statusLabels: Record<string, string> = {
    AR: 'Billing (AR)',
    OR: 'Registration (OR)',
    ODC: 'Deferred credits (ODC)',
    OBI: 'Other income (OBI)',
    OBS: 'Other segment (OBS)',
};

export default function ReportsIndex({
    from,
    to,
    collector,
    collectors,
    collectionsByStatus,
    collections,
    collectionsSummary,
    outstanding,
    zone,
    search,
    zones,
    summary,
}: {
    from: string;
    to: string;
    collector: string;
    collectors: string[];
    collectionsByStatus: { payment_status: string; total: number; count: number }[];
    collections: Paginator<CollectionRow>;
    collectionsSummary: { total: number; count: number };
    outstanding: Paginator<OutstandingRow>;
    zone: string;
    search: string;
    zones: string[];
    summary: {
        outstanding_consumers: number;
        outstanding_total: number;
        receivables_open_total: number;
        deferred_open_total: number;
    };
}) {
    const csvParams = new URLSearchParams({ from, to, collector });
    const csvUrl = `/reports/collections.csv?${csvParams.toString()}`;

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">Reports</h1>
                    <p className="text-xs text-slate-500">
                        Collection summary for a date range and outstanding
                        balances per consumer.
                    </p>
                </div>
            }
        >
            <Head title="Reports" />
            <FlashMessage className="mb-4" />

            <form action="/reports" method="get" className="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
                <div>
                    <label htmlFor="from" className="mb-1 block text-xs font-medium text-slate-600">From</label>
                    <input id="from" name="from" type="date" defaultValue={from} className={inputClass} />
                </div>
                <div>
                    <label htmlFor="to" className="mb-1 block text-xs font-medium text-slate-600">To</label>
                    <input id="to" name="to" type="date" defaultValue={to} className={inputClass} />
                </div>
                <div>
                    <label htmlFor="collector" className="mb-1 block text-xs font-medium text-slate-600">Collector</label>
                    <select id="collector" name="collector" defaultValue={collector} className={inputClass}>
                        <option value="">All collectors</option>
                        {collectors.map((name) => (
                            <option key={name} value={name}>{name}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label htmlFor="zone" className="mb-1 block text-xs font-medium text-slate-600">Zone (outstanding)</label>
                    <select id="zone" name="zone" defaultValue={zone} className={inputClass}>
                        <option value="">All zones</option>
                        {zones.map((option) => (
                            <option key={option} value={option}>{option}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label htmlFor="search" className="mb-1 block text-xs font-medium text-slate-600">Consumer (outstanding)</label>
                    <input id="search" name="search" type="search" defaultValue={search} placeholder="Account, name or meter" className={`w-56 ${inputClass}`} />
                </div>
                <button type="submit" className="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                    Run reports
                </button>
            </form>

            <div className="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard label="Collected in range" value={peso.format(collectionsSummary.total)} hint={`${collectionsSummary.count} collection(s)`} />
                <SummaryCard label="Outstanding consumers" value={summary.outstanding_consumers.toLocaleString()} hint="With bills, receivables or credits open" />
                <SummaryCard label="Outstanding total" value={peso.format(summary.outstanding_total)} hint="Bills + receivables + deferred credits" />
                <SummaryCard label="Receivables / credits open" value={`${peso.format(summary.receivables_open_total)} / ${peso.format(summary.deferred_open_total)}`} hint="Other receivables / deferred credits" />
            </div>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">Collection summary</h2>
                        <p className="mt-1 text-xs text-slate-500">
                            {from} to {to}
                            {collector ? ` · collector ${collector}` : ' · all collectors'}
                        </p>
                    </div>
                    <a href={csvUrl} className="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Download CSV
                    </a>
                </div>

                <div className="grid gap-px border-b border-slate-200 bg-slate-100 sm:grid-cols-2 xl:grid-cols-5">
                    {collectionsByStatus.map((row) => (
                        <div key={row.payment_status} className="bg-white px-5 py-4">
                            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                                {statusLabels[row.payment_status] ?? row.payment_status}
                            </p>
                            <p className="mt-1 text-lg font-semibold text-slate-900">{peso.format(row.total)}</p>
                            <p className="text-xs text-slate-500">{row.count} collection(s)</p>
                        </div>
                    ))}
                    {collectionsByStatus.length === 0 && (
                        <p className="bg-white px-5 py-4 text-sm text-slate-500">No collections in this range.</p>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Receipt</th>
                                <th className="px-4 py-3">Account</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3 text-right">Amount</th>
                                <th className="px-4 py-3">Collector</th>
                                <th className="px-4 py-3">Paid</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {collections.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <a href={`/cashier/receipt/${row.receipt_no}`} target="_blank" rel="noreferrer" className="font-mono text-xs text-sky-600 hover:text-sky-700">
                                            {row.receipt_no}
                                        </a>
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">{row.account_no ?? '—'}</p>
                                        <p className="text-xs text-slate-500">{row.client_name}</p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge tone="emerald">{statusLabels[row.payment_status ?? ''] ?? row.payment_status ?? '—'}</Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right font-medium text-slate-900">{peso.format(row.amount)}</td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{row.collected_by ?? '—'}</td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{row.paid_at ?? '—'}</td>
                                </tr>
                            ))}
                            {collections.data.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="px-5 py-8 text-center text-sm text-slate-500">No collections match this range.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={collections} />
            </section>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">Outstanding balances</h2>
                    <p className="mt-1 text-xs text-slate-500">
                        Unpaid generated bills (including assessed penalties),
                        open receivables and deferred credits per consumer.
                    </p>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Consumer</th>
                                <th className="px-4 py-3">Oldest due</th>
                                <th className="px-4 py-3 text-right">Bills</th>
                                <th className="px-4 py-3 text-right">Receivables</th>
                                <th className="px-4 py-3 text-right">Credits</th>
                                <th className="px-4 py-3 text-right">Total outstanding</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {outstanding.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">{row.account_no} — {row.name}</p>
                                        <p className="text-xs text-slate-500">{row.reader_id ?? 'No zone'} · Meter {row.meter_id ?? '—'}</p>
                                        {row.is_disconnected && (
                                            <span className="mt-1 inline-block"><Badge tone="rose">Disconnected</Badge></span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{row.oldest_due_date ?? '—'}</td>
                                    <td className="px-4 py-3 text-right">
                                        {peso.format(row.bills_total)}
                                        <span className="block text-xs text-slate-400">{row.bills_count} bill(s)</span>
                                    </td>
                                    <td className="px-4 py-3 text-right">{peso.format(row.receivables_total)}</td>
                                    <td className="px-4 py-3 text-right">{peso.format(row.deferred_total)}</td>
                                    <td className="px-4 py-3 text-right font-semibold text-slate-900">{peso.format(row.grand_total)}</td>
                                </tr>
                            ))}
                            {outstanding.data.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="px-5 py-10 text-center text-sm text-slate-500">No outstanding balances match this filter.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={outstanding} />
            </section>
        </AppLayout>
    );
}

function SummaryCard({ label, value, hint }: { label: string; value: string; hint: string }) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5">
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
            <p className="mt-2 text-xl font-semibold text-slate-900">{value}</p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
