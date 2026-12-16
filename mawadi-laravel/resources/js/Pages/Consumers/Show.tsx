import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';

type Consumer = {
    id: number;
    account_no: string;
    name: string;
    consumer_type: string;
    location: string | null;
    contacts: string | null;
    reader_id: string | null;
    meter_id: string | null;
    payment_mode: string | null;
    is_registered: boolean;
    has_senior_discount: boolean;
    has_franchise_discount: boolean;
    is_active: boolean;
    created_at: string | null;
};

type Stats = {
    billed: number;
    paid: number;
    receivables: number;
    credits: number;
    billing_count: number;
    payment_count: number;
};

type Billing = {
    id: number;
    reading_date: string | null;
    consume: number;
    rate: number;
    penalty: number;
    status: string;
    due_date: string | null;
    is_paid: boolean;
};

type Payment = {
    id: number;
    paid_at: string | null;
    amount: number;
    billing_id: number | null;
    collected_by: string | null;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

const statusLabels: Record<string, string> = {
    Y: 'Open',
    NP: 'Pending billing',
    C: 'For cashier',
    P: 'Paid',
    N: 'Voided',
};

export default function ConsumerShow({
    consumer,
    stats,
    billings,
    payments,
}: {
    consumer: Consumer;
    stats: Stats;
    billings: Billing[];
    payments: Payment[];
}) {
    const { auth } = usePage<PageProps>().props;
    const isAdmin = auth.user.role === 'AD';

    const toggle = () => {
        router.patch(
            `/consumers/${consumer.id}/toggle`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-lg font-semibold text-slate-900">
                                {consumer.name}
                            </h1>
                            <Badge tone={consumer.is_active ? 'emerald' : 'rose'}>
                                {consumer.is_active ? 'Active' : 'Inactive'}
                            </Badge>
                        </div>
                        <p className="font-mono text-xs text-slate-500">
                            {consumer.account_no}
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link
                            href="/consumers"
                            className="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                        >
                            Back to list
                        </Link>
                        {isAdmin && (
                            <>
                                <button
                                    type="button"
                                    onClick={toggle}
                                    className="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"
                                >
                                    {consumer.is_active
                                        ? 'Deactivate'
                                        : 'Activate'}
                                </button>
                                <Link
                                    href={`/consumers/${consumer.id}/edit`}
                                    className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                                >
                                    Edit consumer
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={consumer.name} />

            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total billed"
                    value={peso.format(stats.billed)}
                    hint={`${stats.billing_count.toLocaleString()} billing cycles`}
                />
                <StatCard
                    label="Total paid"
                    value={peso.format(stats.paid)}
                    hint={`${stats.payment_count.toLocaleString()} payments`}
                    tone="emerald"
                />
                <StatCard
                    label="Receivables"
                    value={peso.format(stats.receivables)}
                    hint="Outstanding carry-over balance"
                    tone="rose"
                />
                <StatCard
                    label="Deferred credits"
                    value={peso.format(stats.credits)}
                    hint="Credits available for future bills"
                    tone="amber"
                />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-3">
                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Account details
                    </h2>
                    <dl className="mt-4 space-y-3 text-sm">
                        <Detail label="Type" value={consumer.consumer_type} />
                        <Detail
                            label="Address"
                            value={consumer.location ?? '—'}
                        />
                        <Detail
                            label="Contact"
                            value={consumer.contacts ?? '—'}
                        />
                        <Detail label="Zone / reader" value={consumer.reader_id ?? '—'} />
                        <Detail label="Meter no." value={consumer.meter_id ?? '—'} />
                        <Detail
                            label="Payment mode"
                            value={consumer.payment_mode ?? '—'}
                        />
                        <Detail
                            label="Registered"
                            value={consumer.is_registered ? 'Yes' : 'No'}
                        />
                        <Detail
                            label="Created"
                            value={consumer.created_at ?? '—'}
                        />
                    </dl>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Discounts
                    </h2>
                    <div className="mt-4 space-y-3">
                        <div className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            <span className="text-slate-600">
                                Senior citizen
                            </span>
                            <Badge
                                tone={
                                    consumer.has_senior_discount
                                        ? 'emerald'
                                        : 'slate'
                                }
                            >
                                {consumer.has_senior_discount ? 'Yes' : 'No'}
                            </Badge>
                        </div>
                        <div className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            <span className="text-slate-600">Franchise</span>
                            <Badge
                                tone={
                                    consumer.has_franchise_discount
                                        ? 'sky'
                                        : 'slate'
                                }
                            >
                                {consumer.has_franchise_discount ? 'Yes' : 'No'}
                            </Badge>
                        </div>
                    </div>

                    <p className="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                        Discounts are applied automatically when the Phase 2
                        billing engine computes a cycle.
                    </p>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Account health
                    </h2>
                    <div className="mt-4 space-y-4 text-sm">
                        <div>
                            <div className="flex items-center justify-between">
                                <span className="text-slate-600">
                                    Collection rate
                                </span>
                                <span className="font-medium text-slate-900">
                                    {stats.billed > 0
                                        ? Math.min(
                                              100,
                                              Math.round(
                                                  (stats.paid / stats.billed) *
                                                      100,
                                              ),
                                          )
                                        : 0}
                                    %
                                </span>
                            </div>
                            <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    className="h-full rounded-full bg-emerald-500"
                                    style={{
                                        width: `${
                                            stats.billed > 0
                                                ? Math.min(
                                                      100,
                                                      (stats.paid /
                                                          stats.billed) *
                                                          100,
                                                  )
                                                : 0
                                        }%`,
                                    }}
                                />
                            </div>
                        </div>

                        <p className="text-xs text-slate-500">
                            Billed figures reflect imported legacy billings;
                            collection rate is a quick indicator only.
                        </p>
                    </div>
                </section>
            </div>

            <div className="mt-6 grid gap-4 xl:grid-cols-2">
                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">
                                Recent billings
                            </h2>
                            <p className="text-xs text-slate-500">
                                Latest {billings.length} cycles
                            </p>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">m³</th>
                                    <th className="px-5 py-3">Rate</th>
                                    <th className="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {billings.map((billing) => (
                                    <tr key={billing.id}>
                                        <td className="px-5 py-3 text-slate-600">
                                            {billing.reading_date ?? '—'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {billing.consume}
                                        </td>
                                        <td className="px-5 py-3">
                                            <span className="font-medium text-slate-900">
                                                {peso.format(billing.rate)}
                                            </span>
                                            {billing.penalty > 0 && (
                                                <span className="ml-1 text-xs text-rose-600">
                                                    +{peso.format(billing.penalty)}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-5 py-3">
                                            <Badge
                                                tone={
                                                    billing.is_paid
                                                        ? 'emerald'
                                                        : 'amber'
                                                }
                                            >
                                                {statusLabels[billing.status] ??
                                                    billing.status}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}

                                {billings.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-5 py-8 text-center text-sm text-slate-500"
                                        >
                                            No billings yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">
                                Recent payments
                            </h2>
                            <p className="text-xs text-slate-500">
                                Latest {payments.length} transactions
                            </p>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Paid at</th>
                                    <th className="px-5 py-3">Amount</th>
                                    <th className="px-5 py-3">Collector</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {payments.map((payment) => (
                                    <tr key={payment.id}>
                                        <td className="px-5 py-3 text-slate-600">
                                            {payment.paid_at ?? '—'}
                                        </td>
                                        <td className="px-5 py-3 font-medium text-slate-900">
                                            {peso.format(payment.amount)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {payment.collected_by ?? '—'}
                                        </td>
                                    </tr>
                                ))}

                                {payments.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-5 py-8 text-center text-sm text-slate-500"
                                        >
                                            No payments recorded.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-start justify-between gap-3">
            <dt className="text-slate-500">{label}</dt>
            <dd className="text-right font-medium text-slate-800">{value}</dd>
        </div>
    );
}

function StatCard({
    label,
    value,
    hint,
    tone = 'slate',
}: {
    label: string;
    value: string;
    hint: string;
    tone?: 'slate' | 'emerald' | 'rose' | 'amber';
}) {
    const tones = {
        slate: 'bg-white border-slate-200',
        emerald: 'bg-emerald-50 border-emerald-200',
        rose: 'bg-rose-50 border-rose-200',
        amber: 'bg-amber-50 border-amber-200',
    };

    return (
        <div className={`rounded-xl border p-5 ${tones[tone]}`}>
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                {label}
            </p>
            <p className="mt-2 text-xl font-semibold text-slate-900">
                {value}
            </p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
