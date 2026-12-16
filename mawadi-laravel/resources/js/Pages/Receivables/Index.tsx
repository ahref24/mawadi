import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type ReceivableRow = {
    id: number;
    account_no: string | null;
    consumer_name: string | null;
    amount: number;
    billing_ref: string | null;
    recorded_on: string | null;
    is_open: boolean;
};

type FeeRow = {
    id: number;
    name: string | null;
    amount: number;
    recorded_on: string | null;
    is_active: boolean;
};

type ConsumerOption = {
    id: number;
    account_no: string;
    name: string;
    meter_id: string | null;
    reader_id: string | null;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

const inputClass =
    'rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500';

export default function ReceivablesIndex({
    receivables,
    status,
    search,
    consumerOptions,
    consumer,
    registrationFees,
    summary,
}: {
    receivables: Paginator<ReceivableRow>;
    status: string;
    search: string;
    consumerOptions: ConsumerOption[];
    consumer: ConsumerOption | null;
    registrationFees: FeeRow[];
    summary: { open_count: number; open_total: number; closed_count: number };
}) {
    const isAdmin = usePage().props.auth.user.role === 'AD';
    const [processing, setProcessing] = useState(false);

    const createForm = useForm({ consumer_id: consumer?.id ?? 0, amount: '', billing_ref: '' });
    const feeForm = useForm({ name: '', amount: '' });

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/receivables', {
            preserveScroll: true,
            onSuccess: () => createForm.reset('amount', 'billing_ref'),
        });
    };

    const submitFee = (event: FormEvent) => {
        event.preventDefault();
        feeForm.post('/receivables/registration-fees', {
            preserveScroll: true,
            onSuccess: () => feeForm.reset(),
        });
    };

    const saveRow = (event: FormEvent, id: number) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget as HTMLFormElement);

        setProcessing(true);
        router.patch(
            `/receivables/${id}`,
            {
                amount: Number(form.get('amount')),
                billing_ref: String(form.get('billing_ref') ?? ''),
            },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const voidRow = (row: ReceivableRow) => {
        if (!window.confirm(`Void receivable #${row.id} (${peso.format(row.amount)})?`)) {
            return;
        }

        router.delete(`/receivables/${row.id}`, { preserveScroll: true });
    };

    const saveFee = (event: FormEvent, id: number) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget as HTMLFormElement);

        router.patch(
            `/receivables/registration-fees/${id}`,
            {
                name: String(form.get('name') ?? ''),
                amount: Number(form.get('amount')),
            },
            { preserveScroll: true },
        );
    };

    const toggleFee = (fee: FeeRow) => {
        router.patch(`/receivables/registration-fees/${fee.id}/toggle`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">Receivables</h1>
                    <p className="text-xs text-slate-500">
                        Other receivables such as registration fees. Cashiers
                        collect them at the cashier desk.
                    </p>
                </div>
            }
        >
            <Head title="Receivables" />
            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-3">
                <SummaryCard label="Open receivables" value={summary.open_count.toLocaleString()} hint="Active balances" />
                <SummaryCard label="Open total" value={peso.format(summary.open_total)} hint="Collectable at the desk" />
                <SummaryCard label="Settled / voided" value={summary.closed_count.toLocaleString()} hint="Closed receivable rows" />
            </div>

            {isAdmin && (
                <section className="mt-5 rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">Record a receivable</h2>
                    <form action="/receivables" method="get" className="mt-4 flex flex-wrap items-end gap-2">
                        <input type="hidden" name="status" value={status} />
                        <div>
                            <label htmlFor="consumer-search" className="mb-1 block text-xs font-medium text-slate-600">Consumer</label>
                            <input id="consumer-search" name="search" type="search" defaultValue={search} placeholder="Account, name or meter" className={`w-72 ${inputClass}`} />
                        </div>
                        <button type="submit" className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700">
                            Search
                        </button>
                    </form>

                    {consumerOptions.length > 0 && !consumer && (
                        <ul className="mt-3 divide-y divide-slate-100">
                            {consumerOptions.map((option) => (
                                <li key={option.id}>
                                    <Link href={`/receivables?status=${status}&consumer_id=${option.id}`} className="flex flex-wrap justify-between gap-2 py-2 text-sm hover:bg-slate-50">
                                        <span className="font-medium text-slate-900">{option.account_no} — {option.name}</span>
                                        <span className="text-xs text-slate-500">Meter {option.meter_id ?? '—'} · {option.reader_id ?? 'No zone'}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}

                    {consumer ? (
                        <form onSubmit={submitCreate} className="mt-4 flex flex-wrap items-end gap-3">
                            <div className="rounded-lg bg-slate-50 px-4 py-2 text-sm">
                                <span className="font-semibold text-slate-900">{consumer.account_no}</span>{' '}
                                <span className="text-slate-600">{consumer.name}</span>
                            </div>
                            <div>
                                <label htmlFor="amount" className="mb-1 block text-xs font-medium text-slate-600">Amount</label>
                                <input id="amount" type="number" min="0.01" step="0.01" value={createForm.data.amount} onChange={(e) => createForm.setData('amount', e.target.value)} required className={`w-36 ${inputClass}`} />
                            </div>
                            <div>
                                <label htmlFor="billing_ref" className="mb-1 block text-xs font-medium text-slate-600">Reference</label>
                                <input id="billing_ref" value={createForm.data.billing_ref} onChange={(e) => createForm.setData('billing_ref', e.target.value)} className={`w-36 ${inputClass}`} />
                            </div>
                            <button type="submit" disabled={createForm.processing} className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40">
                                Record receivable
                            </button>
                        </form>
                    ) : (
                        <p className="mt-3 text-sm text-slate-500">Search and select a consumer to record a receivable.</p>
                    )}
                </section>
            )}

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div className="flex gap-2">
                        {(['open', 'closed', 'all'] as const).map((value) => (
                            <Link
                                key={value}
                                href={`/receivables?status=${value}`}
                                className={`rounded-full px-3 py-1.5 text-sm font-medium ${status === value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'}`}
                            >
                                {value === 'open' ? 'Open' : value === 'closed' ? 'Settled' : 'All'}
                            </Link>
                        ))}
                    </div>
                    <form action="/receivables" method="get" className="flex items-center gap-2">
                        <input type="hidden" name="status" value={status} />
                        <input type="search" name="search" defaultValue={search} placeholder="Account or name" className={`w-56 ${inputClass}`} />
                        <button type="submit" className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700">
                            Filter
                        </button>
                    </form>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Receivable</th>
                                <th className="px-4 py-3 text-right">Amount</th>
                                <th className="px-4 py-3 text-right">Reference</th>
                                <th className="px-4 py-3">Recorded</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {receivables.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">#{row.id} · {row.account_no}</p>
                                        <p className="text-xs text-slate-500">{row.consumer_name ?? 'No consumer'}</p>
                                        <span className="mt-1 inline-block">
                                            <Badge tone={row.is_open ? 'emerald' : 'slate'}>{row.is_open ? 'Open' : 'Settled'}</Badge>
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {isAdmin && row.is_open ? (
                                            <form onSubmit={(e) => saveRow(e, row.id)} className="flex items-center justify-end gap-1">
                                                <input name="amount" type="number" min="0.01" step="0.01" defaultValue={row.amount.toFixed(2)} required className={`w-28 ${inputClass}`} aria-label="Amount" />
                                                <input name="billing_ref" defaultValue={row.billing_ref ?? ''} placeholder="Ref" className={`w-24 ${inputClass}`} aria-label="Reference" />
                                                <button type="submit" disabled={processing} className="text-xs font-medium text-sky-600 hover:text-sky-700">Save</button>
                                            </form>
                                        ) : (
                                            <span className="font-medium text-slate-900">{peso.format(row.amount)}</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-right text-slate-600">{row.billing_ref ?? '—'}</td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{row.recorded_on ?? '—'}</td>
                                    <td className="px-4 py-3 text-right">
                                        {isAdmin && row.is_open && (
                                            <button type="button" onClick={() => voidRow(row)} className="text-xs font-medium text-rose-600 hover:text-rose-700">
                                                Void
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {receivables.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-5 py-10 text-center text-sm text-slate-500">No receivables match this filter.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={receivables} />
            </section>

            <section id="registration-fees" className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">Registration fees</h2>
                    <p className="mt-1 text-xs text-slate-500">Reference fee amounts used when opening new connections.</p>
                </div>

                {isAdmin && (
                    <form onSubmit={submitFee} className="flex flex-wrap items-end gap-2 border-b border-slate-200 px-5 py-4">
                        <div>
                            <label htmlFor="fee-name" className="mb-1 block text-xs text-slate-500">Name</label>
                            <input id="fee-name" value={feeForm.data.name} onChange={(e) => feeForm.setData('name', e.target.value)} className={`w-48 ${inputClass}`} />
                        </div>
                        <div>
                            <label htmlFor="fee-amount" className="mb-1 block text-xs text-slate-500">Amount</label>
                            <input id="fee-amount" type="number" min="0" step="0.01" value={feeForm.data.amount} onChange={(e) => feeForm.setData('amount', e.target.value)} required className={`w-32 ${inputClass}`} />
                        </div>
                        <button type="submit" disabled={feeForm.processing} className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-40">
                            Add fee
                        </button>
                    </form>
                )}

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Fee</th>
                                <th className="px-4 py-3 text-right">Amount</th>
                                <th className="px-4 py-3">Recorded</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {registrationFees.map((fee) => (
                                <tr key={fee.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">{fee.name ?? 'Registration fee'}</p>
                                        <span className="mt-1 inline-block">
                                            <Badge tone={fee.is_active ? 'emerald' : 'slate'}>{fee.is_active ? 'Active' : 'Inactive'}</Badge>
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {isAdmin ? (
                                            <form onSubmit={(e) => saveFee(e, fee.id)} className="flex items-center justify-end gap-1">
                                                <input name="name" defaultValue={fee.name ?? ''} placeholder="Name" className={`w-36 ${inputClass}`} aria-label="Fee name" />
                                                <input name="amount" type="number" min="0" step="0.01" defaultValue={fee.amount.toFixed(2)} required className={`w-28 ${inputClass}`} aria-label="Fee amount" />
                                                <button type="submit" className="text-xs font-medium text-sky-600 hover:text-sky-700">Save</button>
                                            </form>
                                        ) : (
                                            peso.format(fee.amount)
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{fee.recorded_on ?? '—'}</td>
                                    <td className="px-4 py-3 text-right">
                                        {isAdmin && (
                                            <button type="button" onClick={() => toggleFee(fee)} className="text-xs font-medium text-sky-600 hover:text-sky-700">
                                                {fee.is_active ? 'Deactivate' : 'Activate'}
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {registrationFees.length === 0 && (
                                <tr>
                                    <td colSpan={4} className="px-5 py-8 text-center text-sm text-slate-500">No registration fees recorded.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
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
