import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps, Paginator } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

type ReadingRow = {
    id: number;
    account_no: string | null;
    zone: string | null;
    consumer_name: string | null;
    consumer_type: string | null;
    meter_id: string | null;
    location: string | null;
    has_senior_discount: boolean;
    has_franchise_discount: boolean;
    new_register: string | null;
    start_day: number | null;
    prev_reading_date: string | null;
    prev_reading: number | null;
    new_reading_date: string | null;
    new_reading: number | null;
    consume: number | null;
    due_date: string | null;
    arrears: number;
    installment_balance: number;
    extra_materials: number;
    status: string;
    carried_balance: number;
    total_due: number | null;
    total_after_due: number | null;
    reading_entered_by: string | null;
    reading_entered_at: string | null;
};

type Summary = {
    open: number;
    captured: number;
    duplicate_consumers: number;
};

type Preview = {
    consume: number;
    rate: number;
    sc_discount: number;
    ft_discount: number;
    total_due: number;
    penalty: number;
    total_after_due: number;
    manual_rate_applied: boolean;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

type ReadingEntry = {
    new_reading: string;
    reading_date: string;
    due_date: string;
    manual_rate: string;
};

function defaultEntry(): ReadingEntry {
    const today = new Date();
    const due = new Date();
    due.setDate(due.getDate() + 10);

    return {
        new_reading: '',
        reading_date: dateInput(today),
        due_date: dateInput(due),
        manual_rate: '',
    };
}

function dateInput(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export default function ReadingsIndex({
    billings,
    status,
    zone,
    search,
    zones,
    summary,
}: {
    billings: Paginator<ReadingRow>;
    status: string;
    zone: string;
    search: string;
    zones: string[];
    summary: Summary;
}) {
    const [entries, setEntries] = useState<Record<number, ReadingEntry>>(() =>
        Object.fromEntries(billings.data.map((row) => [row.id, defaultEntry()])),
    );
    const [bulkSaving, setBulkSaving] = useState(false);

    const pageKey = billings.data.map((row) => row.id).join(',');

    useEffect(() => {
        setEntries((previous) =>
            Object.fromEntries(
                billings.data.map((row) => [
                    row.id,
                    previous[row.id] ?? defaultEntry(),
                ]),
            ),
        );
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [pageKey]);

    const updateEntry = (id: number, patch: Partial<ReadingEntry>) => {
        setEntries((previous) => ({
            ...previous,
            [id]: { ...(previous[id] ?? defaultEntry()), ...patch },
        }));
    };

    const enteredRows =
        status === 'Y'
            ? billings.data.filter(
                  (row) => (entries[row.id]?.new_reading ?? '').trim() !== '',
              )
            : [];

    const saveEntered = () => {
        if (enteredRows.length === 0 || bulkSaving) {
            return;
        }

        if (
            !window.confirm(
                `Save the present reading for ${enteredRows.length} consumer(s) on this page?\nRows without a present reading are skipped.`,
            )
        ) {
            return;
        }

        setBulkSaving(true);
        router.post(
            '/readings/save-entered',
            {
                readings: enteredRows.map((row) => {
                    const entry = entries[row.id] ?? defaultEntry();

                    return {
                        billing_id: row.id,
                        new_reading: entry.new_reading,
                        reading_date: entry.reading_date,
                        due_date: entry.due_date || null,
                        manual_rate: entry.manual_rate || null,
                    };
                }),
            },
            {
                preserveScroll: true,
                onFinish: () => setBulkSaving(false),
            },
        );
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Meter readings
                    </h1>
                    <p className="text-xs text-slate-500">
                        Capture present readings, review discounts and create
                        the next billing cycle.
                    </p>
                </div>
            }
        >
            <Head title="Readings" />

            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-3">
                <SummaryCard
                    label="Open cycles"
                    value={summary.open.toLocaleString()}
                    hint="Waiting for a reading"
                />
                <SummaryCard
                    label="Captured"
                    value={summary.captured.toLocaleString()}
                    hint="Ready for bill generation"
                />
                <SummaryCard
                    label="Duplicate cycles"
                    value={summary.duplicate_consumers.toLocaleString()}
                    hint="Consumers needing reconciliation"
                    tone={summary.duplicate_consumers > 0 ? 'amber' : undefined}
                />
            </div>

            {summary.duplicate_consumers > 0 && (
                <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Some consumers have more than one open cycle. Those rows
                    cannot be read until the duplicate cycles are reconciled.
                </div>
            )}

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div className="flex gap-2">
                        <StatusTab
                            href="/readings?status=Y"
                            active={status === 'Y'}
                            label="To read"
                        />
                        <StatusTab
                            href="/readings?status=NP"
                            active={status === 'NP'}
                            label="Captured"
                        />
                        <Link
                            href="/billing"
                            className="rounded-full border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            Billing →
                        </Link>
                    </div>

                    <form
                        action="/readings"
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

                {status === 'Y' && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-sky-50/60 px-5 py-3">
                        <p className="text-sm text-slate-600">
                            Present readings entered on this page:{' '}
                            <b className="text-slate-900">
                                {enteredRows.length}
                            </b>{' '}
                            <span className="text-slate-400">
                                (rows without a present reading are skipped)
                            </span>
                        </p>
                        <button
                            type="button"
                            onClick={saveEntered}
                            disabled={enteredRows.length === 0 || bulkSaving}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            {bulkSaving
                                ? 'Saving readings…'
                                : `Save entered readings${enteredRows.length > 0 ? ` (${enteredRows.length})` : ''}`}
                        </button>
                    </div>
                )}

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            {status === 'Y' ? (
                                <tr>
                                    <th className="px-4 py-3">Account</th>
                                    <th className="px-4 py-3">Previous</th>
                                    <th className="px-4 py-3">Present reading</th>
                                    <th className="px-4 py-3">Reading date</th>
                                    <th className="px-4 py-3">Due date</th>
                                    <th className="px-4 py-3 text-right">
                                        Carried balance
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Preview
                                    </th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            ) : (
                                <tr>
                                    <th className="px-4 py-3">Account</th>
                                    <th className="px-4 py-3">Read on</th>
                                    <th className="px-4 py-3 text-right">Used</th>
                                    <th className="px-4 py-3 text-right">Current</th>
                                    <th className="px-4 py-3 text-right">Total due</th>
                                    <th className="px-4 py-3">Due date</th>
                                    <th className="px-4 py-3">Entered by</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            )}
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {status === 'Y'
                                ? billings.data.map((row) => (
                                      <ReadingEntryRow
                                          key={row.id}
                                          row={row}
                                          entry={
                                              entries[row.id] ??
                                              defaultEntry()
                                          }
                                          onChange={(patch) =>
                                              updateEntry(row.id, patch)
                                          }
                                      />
                                  ))
                                : billings.data.map((row) => (
                                      <CapturedRow key={row.id} row={row} />
                                  ))}

                            {billings.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-5 py-10 text-center text-sm text-slate-500"
                                    >
                                        {status === 'Y'
                                            ? 'No open cycles match this filter.'
                                            : 'No captured readings match this filter.'}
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

function ReadingEntryRow({
    row,
    entry: data,
    onChange,
}: {
    row: ReadingRow;
    entry: ReadingEntry;
    onChange: (patch: Partial<ReadingEntry>) => void;
}) {
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [recentlySuccessful, setRecentlySuccessful] = useState(false);

    const setData = (field: keyof ReadingEntry, value: string) =>
        onChange({ [field]: value } as Partial<ReadingEntry>);

    const [preview, setPreview] = useState<Preview | null>(null);
    const [previewError, setPreviewError] = useState('');
    const [previewing, setPreviewing] = useState(false);

    const previous = row.prev_reading ?? 0;
    const present = Number(data.new_reading || 0);
    const consume = present > 0 ? Math.max(0, present - previous) : 0;

    const manualRateRequired = useMemo(
        () =>
            row.new_register?.toUpperCase() === 'Y' &&
            (row.start_day ?? 0) >= 11 &&
            consume >= 1 &&
            consume <= 9,
        [row.new_register, row.start_day, consume],
    );

    useEffect(() => {
        if (!data.new_reading || Number(data.new_reading) < previous) {
            setPreview(null);
            setPreviewError('');
            return;
        }

        if (manualRateRequired && !data.manual_rate) {
            setPreview(null);
            setPreviewError('A manual rate is required for this reading.');
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setPreviewing(true);
            setPreviewError('');

            try {
                const token =
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') ?? '';
                const response = await fetch(`/readings/${row.id}/preview`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify(data),
                    signal: controller.signal,
                });

                const payload = await response.json();
                if (!response.ok) {
                    setPreview(null);
                    setPreviewError(payload.message ?? 'Unable to preview.');
                } else {
                    setPreview(payload);
                }
            } catch (error) {
                if ((error as Error).name !== 'AbortError') {
                    setPreview(null);
                }
            } finally {
                setPreviewing(false);
            }
        }, 350);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [data, manualRateRequired, previous, row.id]);

    const save = () => {
        setProcessing(true);
        setErrors({});
        router.patch(`/readings/${row.id}`, data, {
            preserveScroll: true,
            onSuccess: () => {
                setRecentlySuccessful(true);
                window.setTimeout(() => setRecentlySuccessful(false), 2000);
            },
            onError: (validationErrors) =>
                setErrors(validationErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    };

    const hasPresentReading = data.new_reading.trim() !== '';

    return (
        <tr
            className={
                recentlySuccessful
                    ? 'bg-emerald-50/50'
                    : hasPresentReading
                      ? 'bg-sky-50/50'
                      : undefined
            }
        >
            <td className="px-4 py-3 align-top">
                <p className="font-medium text-slate-900">{row.account_no}</p>
                <p className="text-xs text-slate-500">{row.consumer_name}</p>
                <div className="mt-1 flex flex-wrap gap-1">
                    <Badge tone="slate">{row.zone ?? 'No zone'}</Badge>
                    {row.has_senior_discount && <Badge tone="sky">Senior</Badge>}
                    {row.has_franchise_discount && (
                        <Badge tone="violet">Franchise</Badge>
                    )}
                </div>
            </td>
            <td className="px-4 py-3 align-top text-xs text-slate-600">
                <p className="font-mono text-sm text-slate-900">
                    {row.prev_reading?.toFixed(2) ?? '—'}
                </p>
                <p>{row.prev_reading_date ?? '—'}</p>
            </td>
            <td className="px-4 py-3 align-top">
                <input
                    type="number"
                    min={previous}
                    step="0.01"
                    value={data.new_reading}
                    onChange={(event) =>
                        setData('new_reading', event.target.value)
                    }
                    className={`w-28 rounded-md text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500 ${
                        hasPresentReading
                            ? 'border-emerald-400 bg-emerald-50/50'
                            : 'border-gray-300'
                    }`}
                    placeholder="Present"
                />
                <InputError message={errors.new_reading} className="mt-1" />
                {consume > 0 && (
                    <p className="mt-1 text-xs text-slate-500">
                        Used: <b>{consume.toFixed(2)} m³</b>
                    </p>
                )}
                {manualRateRequired && (
                    <div className="mt-2">
                        <label className="text-[11px] font-medium text-amber-700">
                            Manual rate (new registration)
                        </label>
                        <input
                            type="number"
                            min={0}
                            step="0.01"
                            value={data.manual_rate}
                            onChange={(event) =>
                                setData('manual_rate', event.target.value)
                            }
                            className="mt-1 w-28 rounded-md border-amber-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <InputError
                            message={errors.manual_rate}
                            className="mt-1"
                        />
                    </div>
                )}
            </td>
            <td className="px-4 py-3 align-top">
                <input
                    type="date"
                    value={data.reading_date}
                    onChange={(event) =>
                        setData('reading_date', event.target.value)
                    }
                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                />
                <InputError message={errors.reading_date} className="mt-1" />
            </td>
            <td className="px-4 py-3 align-top">
                <input
                    type="date"
                    value={data.due_date}
                    onChange={(event) => setData('due_date', event.target.value)}
                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                />
                <InputError message={errors.due_date} className="mt-1" />
            </td>
            <td className="px-4 py-3 text-right align-top text-slate-600">
                {peso.format(row.carried_balance)}
            </td>
            <td className="px-4 py-3 text-right align-top text-xs">
                {previewing && <span className="text-slate-400">…</span>}
                {preview && (
                    <div className="space-y-0.5">
                        <p>
                            Current{' '}
                            <span className="font-medium text-slate-900">
                                {peso.format(preview.rate)}
                            </span>
                        </p>
                        <p>
                            After due{' '}
                            <span className="font-semibold text-slate-900">
                                {peso.format(preview.total_after_due)}
                            </span>
                        </p>
                    </div>
                )}
                {previewError && (
                    <p className="max-w-48 text-rose-600">{previewError}</p>
                )}
            </td>
            <td className="px-4 py-3 align-top text-right">
                <button
                    type="button"
                    onClick={save}
                    disabled={processing}
                    className="rounded-md bg-slate-900 px-3 py-2 text-xs font-medium text-white hover:bg-slate-800 disabled:opacity-50"
                >
                    Save reading
                </button>
            </td>
        </tr>
    );
}

function CapturedRow({ row }: { row: ReadingRow }) {
    return (
        <tr>
            <td className="px-4 py-3">
                <p className="font-medium text-slate-900">{row.account_no}</p>
                <p className="text-xs text-slate-500">{row.consumer_name}</p>
            </td>
            <td className="px-4 py-3 text-xs text-slate-600">
                <p>{row.new_reading_date ?? '—'}</p>
                <p className="font-mono">
                    Prev {row.prev_reading?.toFixed(2) ?? '—'} → Present{' '}
                    {row.new_reading?.toFixed(2) ?? '—'}
                </p>
            </td>
            <td className="px-4 py-3 text-right font-medium text-slate-900">
                {row.consume?.toFixed(2) ?? '—'}
            </td>
            <td className="px-4 py-3 text-right text-slate-700">
                {row.total_due !== null ? peso.format(row.total_due) : '—'}
            </td>
            <td className="px-4 py-3 text-right font-semibold text-slate-900">
                {row.total_after_due !== null
                    ? peso.format(row.total_after_due)
                    : '—'}
            </td>
            <td className="px-4 py-3 text-xs text-slate-600">
                {row.due_date ?? '—'}
            </td>
            <td className="px-4 py-3 text-xs text-slate-600">
                <p>{row.reading_entered_by ?? '—'}</p>
                <p>{row.reading_entered_at ?? ''}</p>
            </td>
            <td className="px-4 py-3 text-right">
                <Link
                    href="/billing?status=NP"
                    className="text-xs font-medium text-sky-600 hover:text-sky-700"
                >
                    Generate bill
                </Link>
            </td>
        </tr>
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
