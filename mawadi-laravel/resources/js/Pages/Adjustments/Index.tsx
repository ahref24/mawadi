import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { Paginator } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo } from 'react';

type BillingRow = {
    id: number;
    account_no: string | null;
    consumer_name: string | null;
    meter_id: string | null;
    status: string;
    due_date: string | null;
    prev_reading: number;
    new_reading: number;
    consume: number;
    rate: number;
    sc_discount: number;
    ft_discount: number;
    arrears: number;
    installment_balance: number;
    extra_materials: number;
    penalty: number;
    total_due: number;
    total_after_due: number;
};

type HistoryRow = {
    id: number;
    username: string | null;
    reason: string;
    before_values: Record<string, unknown> | null;
    after_values: Record<string, unknown> | null;
    created_at: string | null;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

const statusLabels: Record<string, string> = {
    unpaid: 'Unpaid',
    NP: 'Captured (NP)',
    C: 'For cashier (C)',
    DC: 'Disconnected (DC)',
    P: 'Paid (P)',
    Y: 'Open (Y)',
};

export default function AdjustmentsIndex({
    billings,
    status,
    search,
    selected,
    history,
}: {
    billings: Paginator<BillingRow>;
    status: string;
    search: string;
    selected: BillingRow | null;
    history: HistoryRow[];
}) {
    const form = useForm({
        prev_reading: '',
        new_reading: '',
        consume: '',
        rate: '',
        sc_discount: '',
        ft_discount: '',
        arrears: '',
        installment_balance: '',
        extra_materials: '',
        penalty: '',
        due_date: '',
        reason: '',
    });

    useEffect(() => {
        if (selected) {
            form.setData({
                prev_reading: String(selected.prev_reading),
                new_reading: String(selected.new_reading),
                consume: String(selected.consume),
                rate: String(selected.rate),
                sc_discount: String(selected.sc_discount),
                ft_discount: String(selected.ft_discount),
                arrears: String(selected.arrears),
                installment_balance: String(selected.installment_balance),
                extra_materials: String(selected.extra_materials),
                penalty: String(selected.penalty),
                due_date: selected.due_date ?? '',
                reason: '',
            });
        }
        // Only sync when a different billing is selected.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selected?.id]);

    const preview = useMemo(() => {
        const value = (field: string, fallback: number) => {
            const raw = form.data[field as keyof typeof form.data];
            const parsed = Number(raw);
            return raw !== '' && !Number.isNaN(parsed) ? parsed : fallback;
        };

        if (!selected) {
            return { total: 0, afterDue: 0 };
        }

        const total =
            value('rate', selected.rate) -
            value('sc_discount', selected.sc_discount) -
            value('ft_discount', selected.ft_discount) +
            value('arrears', selected.arrears) +
            value('installment_balance', selected.installment_balance) +
            value('extra_materials', selected.extra_materials);

        return { total, afterDue: total + value('penalty', selected.penalty) };
    }, [form.data, selected]);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (!selected) {
            return;
        }

        if (!window.confirm('Save this billing adjustment? The change will be recorded in the audit history.')) {
            return;
        }

        form.patch(`/adjustments/${selected.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Billing adjustments
                    </h1>
                    <p className="text-xs text-slate-500">
                        Administrator corrections to stored billing values.
                        Paid and voided bills cannot be adjusted.
                    </p>
                </div>
            }
        >
            <Head title="Adjustments" />

            <FlashMessage className="mb-4" />

            <div className="grid gap-5 xl:grid-cols-[1fr_420px]">
                <section className="rounded-xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <div className="flex flex-wrap gap-2">
                            {Object.entries(statusLabels).map(([value, label]) => (
                                <Link
                                    key={value}
                                    href={`/adjustments?status=${value}`}
                                    className={`rounded-full px-3 py-1.5 text-sm font-medium ${
                                        status === value
                                            ? 'bg-slate-900 text-white'
                                            : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    }`}
                                >
                                    {label}
                                </Link>
                            ))}
                        </div>
                        <form action="/adjustments" method="get" className="flex items-center gap-2">
                            <input type="hidden" name="status" value={status} />
                            <input
                                type="search"
                                name="search"
                                defaultValue={search}
                                placeholder="Account, name or meter"
                                className="w-52 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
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
                                    <th className="px-4 py-3">Billing</th>
                                    <th className="px-4 py-3 text-right">Rate</th>
                                    <th className="px-4 py-3 text-right">Penalty</th>
                                    <th className="px-4 py-3 text-right">Total due</th>
                                    <th className="px-4 py-3">Due</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {billings.data.map((row) => (
                                    <tr key={row.id} className={selected?.id === row.id ? 'bg-sky-50' : ''}>
                                        <td className="px-4 py-3">
                                            <p className="font-medium text-slate-900">
                                                {row.account_no} — {row.consumer_name}
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                #{row.id} · Meter {row.meter_id ?? '—'}
                                            </p>
                                            <span className="mt-1 inline-block">
                                                <Badge tone={row.status === 'DC' ? 'rose' : row.status === 'P' ? 'emerald' : 'slate'}>
                                                    {row.status}
                                                </Badge>
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">{peso.format(row.rate)}</td>
                                        <td className="px-4 py-3 text-right">{peso.format(row.penalty)}</td>
                                        <td className="px-4 py-3 text-right font-semibold text-slate-900">
                                            {peso.format(row.total_due)}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-slate-600">{row.due_date ?? '—'}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={`/adjustments?status=${status}&billing_id=${row.id}`}
                                                className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                            >
                                                Adjust
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {billings.data.length === 0 && (
                                    <tr>
                                        <td colSpan={6} className="px-5 py-10 text-center text-sm text-slate-500">
                                            No bills match this filter.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <Pagination paginator={billings} />
                </section>

                <aside className="space-y-5">
                    <section className="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 className="text-sm font-semibold text-slate-900">Adjustment editor</h2>

                        {selected ? (
                            <form onSubmit={submit} className="mt-4 space-y-3">
                                <p className="text-xs text-slate-500">
                                    Billing #{selected.id} · {selected.account_no} ·{' '}
                                    <Badge tone="slate">{selected.status}</Badge>
                                </p>

                                <Field
                                    label="Previous reading"
                                    id="prev_reading"
                                    value={form.data.prev_reading}
                                    onChange={(value) => form.setData('prev_reading', value)}
                                    error={form.errors.prev_reading}
                                />
                                <Field
                                    label="Present reading"
                                    id="new_reading"
                                    value={form.data.new_reading}
                                    onChange={(value) => form.setData('new_reading', value)}
                                    error={form.errors.new_reading}
                                />
                                <Field
                                    label="Consumption (cu.m.)"
                                    id="consume"
                                    value={form.data.consume}
                                    onChange={(value) => form.setData('consume', value)}
                                    error={form.errors.consume}
                                />
                                <Field
                                    label="Rate"
                                    id="rate"
                                    value={form.data.rate}
                                    onChange={(value) => form.setData('rate', value)}
                                    error={form.errors.rate}
                                />
                                <div className="grid grid-cols-2 gap-3">
                                    <Field
                                        label="SC discount"
                                        id="sc_discount"
                                        value={form.data.sc_discount}
                                        onChange={(value) => form.setData('sc_discount', value)}
                                        error={form.errors.sc_discount}
                                    />
                                    <Field
                                        label="FT discount"
                                        id="ft_discount"
                                        value={form.data.ft_discount}
                                        onChange={(value) => form.setData('ft_discount', value)}
                                        error={form.errors.ft_discount}
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-3">
                                    <Field
                                        label="Arrears"
                                        id="arrears"
                                        value={form.data.arrears}
                                        onChange={(value) => form.setData('arrears', value)}
                                        error={form.errors.arrears}
                                    />
                                    <Field
                                        label="Installment balance"
                                        id="installment_balance"
                                        value={form.data.installment_balance}
                                        onChange={(value) => form.setData('installment_balance', value)}
                                        error={form.errors.installment_balance}
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-3">
                                    <Field
                                        label="Extra materials"
                                        id="extra_materials"
                                        value={form.data.extra_materials}
                                        onChange={(value) => form.setData('extra_materials', value)}
                                        error={form.errors.extra_materials}
                                    />
                                    <Field
                                        label="Penalty (stored)"
                                        id="penalty"
                                        value={form.data.penalty}
                                        onChange={(value) => form.setData('penalty', value)}
                                        error={form.errors.penalty}
                                    />
                                </div>

                                <div>
                                    <label htmlFor="due_date" className="mb-1 block text-xs font-medium text-slate-600">
                                        Due date
                                    </label>
                                    <input
                                        id="due_date"
                                        type="date"
                                        value={form.data.due_date}
                                        onChange={(event) => form.setData('due_date', event.target.value)}
                                        className="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    />
                                    <InputError message={form.errors.due_date} className="mt-1" />
                                </div>

                                <div className="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                    <p>
                                        Total due:{' '}
                                        <span className="font-semibold text-slate-900">{peso.format(preview.total)}</span>
                                    </p>
                                    <p className="text-xs text-slate-500">
                                        With stored penalty: {peso.format(preview.afterDue)}
                                    </p>
                                </div>

                                <div>
                                    <label htmlFor="reason" className="mb-1 block text-xs font-medium text-slate-600">
                                        Reason (required, recorded in audit history)
                                    </label>
                                    <textarea
                                        id="reason"
                                        value={form.data.reason}
                                        onChange={(event) => form.setData('reason', event.target.value)}
                                        rows={3}
                                        required
                                        className="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    />
                                    <InputError message={form.errors.reason} className="mt-1" />
                                </div>

                                <button
                                    type="submit"
                                    disabled={form.processing || selected.status === 'P'}
                                    className="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                                >
                                    {selected.status === 'P' ? 'Paid bills cannot be adjusted' : 'Save adjustment'}
                                </button>
                            </form>
                        ) : (
                            <p className="mt-3 text-sm text-slate-500">
                                Select a billing row to edit its stored values.
                            </p>
                        )}
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 className="text-sm font-semibold text-slate-900">Audit history</h2>
                        {history.length === 0 ? (
                            <p className="mt-3 text-sm text-slate-500">No adjustments recorded for this billing.</p>
                        ) : (
                            <ul className="mt-3 space-y-3">
                                {history.map((entry) => (
                                    <li key={entry.id} className="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                        <p className="font-medium text-slate-800">
                                            {entry.username ?? '—'} · {entry.created_at ?? ''}
                                        </p>
                                        <p className="mt-1">{entry.reason}</p>
                                        <p className="mt-1 font-mono text-[11px] text-slate-500">
                                            {summarizeChanges(entry.before_values, entry.after_values)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </aside>
            </div>
        </AppLayout>
    );
}

function Field({
    label,
    id,
    value,
    onChange,
    error,
}: {
    label: string;
    id: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    return (
        <div>
            <label htmlFor={id} className="mb-1 block text-xs font-medium text-slate-600">
                {label}
            </label>
            <input
                id={id}
                type="number"
                min="0"
                step="0.01"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
            />
            <InputError message={error} className="mt-1" />
        </div>
    );
}

function summarizeChanges(
    before: Record<string, unknown> | null,
    after: Record<string, unknown> | null,
): string {
    if (!before || !after) {
        return '';
    }

    return Object.keys(after)
        .filter((key) => String(before[key] ?? '') !== String(after[key] ?? ''))
        .map((key) => `${key}: ${before[key] ?? '—'} → ${after[key] ?? '—'}`)
        .join(' · ');
}
