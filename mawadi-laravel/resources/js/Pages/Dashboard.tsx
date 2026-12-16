import AppLayout from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';

type Stats = {
    consumers: number;
    active_consumers: number;
    open_cycles: number;
    for_cashier: number;
    paid_cycles: number;
    collected: number;
    receivables: number;
    credits: number;
};

type StatusRow = { status: string; total: number };
type ZoneRow = { zone: string; total: number };
type PaymentRow = {
    id: number;
    account_no: string | null;
    consumer: string | null;
    amount: number;
    paid_at: string | null;
    collected_by: string | null;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

const statusLabels: Record<string, string> = {
    Y: 'Open cycles',
    NP: 'Pending billing',
    C: 'For cashier',
    P: 'Paid',
    N: 'Voided',
    UNSET: 'Unset',
};

export default function Dashboard({
    stats,
    statusBreakdown,
    zones,
    recentPayments,
}: {
    stats: Stats;
    statusBreakdown: StatusRow[];
    zones: ZoneRow[];
    recentPayments: PaymentRow[];
}) {
    const totalStatus = statusBreakdown.reduce(
        (sum, row) => sum + row.total,
        0,
    );

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Billing overview
                    </h1>
                    <p className="text-xs text-slate-500">
                        Legacy data imported and ready for module build-out.
                    </p>
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Active consumers"
                    value={stats.active_consumers.toLocaleString()}
                    hint={`${stats.consumers.toLocaleString()} total accounts`}
                />
                <StatCard
                    label="For cashier"
                    value={stats.for_cashier.toLocaleString()}
                    hint={`${stats.open_cycles.toLocaleString()} open reading cycles`}
                    tone="amber"
                />
                <StatCard
                    label="Collected (all time)"
                    value={peso.format(stats.collected)}
                    hint={`${stats.paid_cycles.toLocaleString()} paid cycles`}
                    tone="emerald"
                />
                <StatCard
                    label="Receivables"
                    value={peso.format(stats.receivables)}
                    hint={`${peso.format(stats.credits)} deferred credits`}
                    tone="rose"
                />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-5">
                <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Billing cycle status
                    </h2>
                    <p className="text-xs text-slate-500">
                        Imported from `mawadi_transaction.tran_show`.
                    </p>

                    <div className="mt-5 space-y-4">
                        {statusBreakdown.map((row) => {
                            const share = totalStatus
                                ? Math.round((row.total / totalStatus) * 100)
                                : 0;

                            return (
                                <div key={row.status}>
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="font-medium text-slate-700">
                                            {statusLabels[row.status] ??
                                                row.status}
                                        </span>
                                        <span className="text-slate-500">
                                            {row.total.toLocaleString()} ·{' '}
                                            {share}%
                                        </span>
                                    </div>
                                    <div className="mt-1.5 h-2 rounded-full bg-slate-100">
                                        <div
                                            className="h-2 rounded-full bg-sky-500"
                                            style={{ width: `${share}%` }}
                                        />
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-3">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Consumers per zone
                    </h2>
                    <p className="text-xs text-slate-500">
                        Meter reader assignments from the legacy consumer list.
                    </p>

                    <div className="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        {zones.map((zone) => (
                            <div
                                key={zone.zone}
                                className="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"
                            >
                                <span className="font-medium text-slate-700">
                                    {zone.zone}
                                </span>
                                <span className="text-slate-500">
                                    {zone.total}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            </div>

            <section className="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            Recent collections
                        </h2>
                        <p className="text-xs text-slate-500">
                            Latest payments from the legacy cashier log.
                        </p>
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3 font-medium">
                                    Account
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Consumer
                                </th>
                                <th className="px-5 py-3 font-medium">Paid</th>
                                <th className="px-5 py-3 font-medium">
                                    Amount
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Collected by
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {recentPayments.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        No payments imported yet.
                                    </td>
                                </tr>
                            )}
                            {recentPayments.map((payment) => (
                                <tr key={payment.id}>
                                    <td className="px-5 py-3 font-mono text-xs text-slate-600">
                                        {payment.account_no ?? '—'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-700">
                                        {payment.consumer ?? 'Unknown account'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-500">
                                        {payment.paid_at ?? '—'}
                                    </td>
                                    <td className="px-5 py-3 font-medium text-slate-900">
                                        {peso.format(payment.amount)}
                                    </td>
                                    <td className="px-5 py-3 text-slate-500">
                                        {payment.collected_by ?? '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white/60 p-5">
                <h2 className="text-sm font-semibold text-slate-900">
                    Build roadmap
                </h2>
                <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    {[
                        ['0', 'Foundation', 'Auth, schema, legacy import'],
                        ['1', 'Consumers & tariffs', 'CRUD, readers, XLSX import'],
                        ['2', 'Readings & billing', 'Calculator, cycles, invoices'],
                        ['3', 'Cashiering', 'Payments, receipts, notices'],
                        ['4', 'Materials & reports', 'Stock, credits, 6 reports'],
                    ].map(([phase, title, detail]) => (
                        <div
                            key={phase}
                            className="rounded-lg border border-slate-200 bg-white p-3"
                        >
                            <span className="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">
                                {phase}
                            </span>
                            <p className="mt-2 text-sm font-medium text-slate-900">
                                {title}
                            </p>
                            <p className="mt-0.5 text-xs text-slate-500">
                                {detail}
                            </p>
                        </div>
                    ))}
                </div>
            </section>
        </AppLayout>
    );
}

function StatCard({
    label,
    value,
    hint,
    tone = 'sky',
}: {
    label: string;
    value: string;
    hint: string;
    tone?: 'sky' | 'amber' | 'emerald' | 'rose';
}) {
    const tones = {
        sky: 'bg-sky-50 text-sky-700 ring-sky-100',
        amber: 'bg-amber-50 text-amber-700 ring-amber-100',
        emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        rose: 'bg-rose-50 text-rose-700 ring-rose-100',
    };

    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5">
            <div
                className={`inline-flex rounded-md px-2 py-1 text-[10px] font-semibold uppercase tracking-widest ring-1 ${tones[tone]}`}
            >
                {label}
            </div>
            <p className="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
                {value}
            </p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
