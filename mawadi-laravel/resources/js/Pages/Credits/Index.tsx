import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type CreditRow = {
    id: number;
    account_no: string | null;
    consumer_name: string | null;
    amount: number;
    credit_tag: string | null;
    items: string | null;
    billing_ref: string | null;
    recorded_on: string | null;
    is_open: boolean;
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

export default function CreditsIndex({
    credits,
    status,
    tag,
    tags,
    search,
    consumerOptions,
    consumer,
    summary,
}: {
    credits: Paginator<CreditRow>;
    status: string;
    tag: string;
    tags: string[];
    search: string;
    consumerOptions: ConsumerOption[];
    consumer: ConsumerOption | null;
    summary: { open_count: number; open_total: number; emat_open_total: number; reg_open_total: number };
}) {
    const isAdmin = usePage().props.auth.user.role === 'AD';
    const [processing, setProcessing] = useState(false);

    const createForm = useForm({
        consumer_id: consumer?.id ?? 0,
        amount: '',
        credit_tag: 'REG',
        items: '',
        billing_ref: '',
    });

    const submitCreate = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/credits', {
            preserveScroll: true,
            onSuccess: () => createForm.reset('amount', 'items', 'billing_ref'),
        });
    };

    const saveRow = (event: FormEvent, id: number) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget as HTMLFormElement);

        setProcessing(true);
        router.patch(
            `/credits/${id}`,
            {
                amount: Number(form.get('amount')),
                credit_tag: String(form.get('credit_tag') ?? ''),
                items: String(form.get('items') ?? ''),
                billing_ref: String(form.get('billing_ref') ?? ''),
            },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const voidRow = (row: CreditRow) => {
        if (!window.confirm(`Void deferred credit #${row.id} (${peso.format(row.amount)})?`)) {
            return;
        }

        router.delete(`/credits/${row.id}`, { preserveScroll: true });
    };

    const tagSuggestions = Array.from(new Set(['REG', 'EMAT', ...tags]));

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">Deferred credits</h1>
                    <p className="text-xs text-slate-500">
                        Other deferred credits (REG, EMAT and others).
                        Cashiers collect them at the cashier desk.
                    </p>
                </div>
            }
        >
            <Head title="Credits" />
            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard label="Open credits" value={summary.open_count.toLocaleString()} hint="Active deferred balances" />
                <SummaryCard label="Open total" value={peso.format(summary.open_total)} hint="All open tags" />
                <SummaryCard label="REG open" value={peso.format(summary.reg_open_total)} hint="Registration-related credits" />
                <SummaryCard label="EMAT open" value={peso.format(summary.emat_open_total)} hint="Extra-materials charges" />
            </div>

            {isAdmin && (
                <section className="mt-5 rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">Record a deferred credit</h2>
                    <form action="/credits" method="get" className="mt-4 flex flex-wrap items-end gap-2">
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
                                    <Link href={`/credits?status=${status}&consumer_id=${option.id}`} className="flex flex-wrap justify-between gap-2 py-2 text-sm hover:bg-slate-50">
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
                                <input id="amount" type="number" min="0.01" step="0.01" value={createForm.data.amount} onChange={(e) => createForm.setData('amount', e.target.value)} required className={`w-32 ${inputClass}`} />
                            </div>
                            <div>
                                <label htmlFor="credit_tag" className="mb-1 block text-xs font-medium text-slate-600">Tag</label>
                                <input id="credit_tag" list="credit-tags" value={createForm.data.credit_tag} onChange={(e) => createForm.setData('credit_tag', e.target.value)} required className={`w-36 ${inputClass}`} />
                                <datalist id="credit-tags">
                                    {tagSuggestions.map((value) => (
                                        <option key={value} value={value} />
                                    ))}
                                </datalist>
                            </div>
                            <div>
                                <label htmlFor="items" className="mb-1 block text-xs font-medium text-slate-600">Items</label>
                                <input id="items" value={createForm.data.items} onChange={(e) => createForm.setData('items', e.target.value)} className={`w-40 ${inputClass}`} />
                            </div>
                            <button type="submit" disabled={createForm.processing} className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40">
                                Record credit
                            </button>
                        </form>
                    ) : (
                        <p className="mt-3 text-sm text-slate-500">Search and select a consumer to record a deferred credit.</p>
                    )}
                </section>
            )}

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div className="flex flex-wrap gap-2">
                        {(['open', 'closed', 'all'] as const).map((value) => (
                            <Link
                                key={value}
                                href={`/credits?status=${value}${tag ? `&tag=${encodeURIComponent(tag)}` : ''}`}
                                className={`rounded-full px-3 py-1.5 text-sm font-medium ${status === value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'}`}
                            >
                                {value === 'open' ? 'Open' : value === 'closed' ? 'Settled' : 'All'}
                            </Link>
                        ))}
                    </div>
                    <form action="/credits" method="get" className="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="status" value={status} />
                        <select name="tag" defaultValue={tag} className={inputClass}>
                            <option value="">All tags</option>
                            {tagSuggestions.map((value) => (
                                <option key={value} value={value}>{value}</option>
                            ))}
                        </select>
                        <input type="search" name="search" defaultValue={search} placeholder="Account or name" className={`w-52 ${inputClass}`} />
                        <button type="submit" className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700">
                            Filter
                        </button>
                    </form>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Credit</th>
                                <th className="px-4 py-3">Tag / Items</th>
                                <th className="px-4 py-3 text-right">Amount</th>
                                <th className="px-4 py-3">Recorded</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {credits.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">#{row.id} · {row.account_no}</p>
                                        <p className="text-xs text-slate-500">{row.consumer_name ?? 'No consumer'}</p>
                                        <span className="mt-1 inline-block">
                                            <Badge tone={row.is_open ? 'emerald' : 'slate'}>{row.is_open ? 'Open' : 'Settled'}</Badge>
                                        </span>
                                    </td>
                                    <td className="px-4 py-3">
                                        {isAdmin && row.is_open ? (
                                            <div className="flex flex-wrap gap-1">
                                                <input name="credit_tag" form={`credit-${row.id}`} defaultValue={row.credit_tag ?? ''} className={`w-28 ${inputClass}`} aria-label="Tag" />
                                                <input name="items" form={`credit-${row.id}`} defaultValue={row.items ?? ''} placeholder="Items" className={`w-36 ${inputClass}`} aria-label="Items" />
                                            </div>
                                        ) : (
                                            <>
                                                {row.credit_tag && <Badge tone="violet">{row.credit_tag}</Badge>}{' '}
                                                <span className="text-slate-600">{row.items ?? '—'}</span>
                                            </>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {isAdmin && row.is_open ? (
                                            <form id={`credit-${row.id}`} onSubmit={(e) => saveRow(e, row.id)} className="flex items-center justify-end gap-1">
                                                <input name="amount" type="number" min="0.01" step="0.01" defaultValue={row.amount.toFixed(2)} required className={`w-28 ${inputClass}`} aria-label="Amount" />
                                                <input type="hidden" name="billing_ref" value={row.billing_ref ?? ''} />
                                                <button type="submit" disabled={processing} className="text-xs font-medium text-sky-600 hover:text-sky-700">Save</button>
                                            </form>
                                        ) : (
                                            <span className="font-medium text-slate-900">{peso.format(row.amount)}</span>
                                        )}
                                    </td>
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
                            {credits.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-5 py-10 text-center text-sm text-slate-500">No deferred credits match this filter.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={credits} />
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
