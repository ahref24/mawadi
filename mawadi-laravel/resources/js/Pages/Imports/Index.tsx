import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { ChangeEvent, FormEvent, useState } from 'react';

type ImportRow = {
    id: number;
    type: string;
    type_label: string;
    filename: string;
    user: string | null;
    imported: number;
    updated: number;
    skipped: number;
    error_count: number;
    created_at: string | null;
};

export default function ImportsIndex({
    imports,
    counts,
}: {
    imports: ImportRow[];
    counts: {
        consumers: number;
        residential_tariffs: number;
        commercial_tariffs: number;
        open_readings: number;
    };
}) {
    const flash = usePage<PageProps>().props.flash;
    const summary = flash.import;

    const [inputKey, setInputKey] = useState(0);
    const [fileName, setFileName] = useState('');

    const { data, setData, post, processing, errors, reset } = useForm<{
        type: string;
        tariff_type: string;
        file: File | null;
        update_existing: boolean;
    }>({
        type: 'consumers',
        tariff_type: 'residential',
        file: null,
        update_existing: false,
    });

    const showTariffOptions = data.type === 'tariffs';
    const showConsumerOptions = data.type === 'consumers';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/imports', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('file');
                setFileName('');
                setInputKey((key) => key + 1);
            },
        });
    };

    const chooseFile = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        setData('file', file);
        setFileName(file?.name ?? '');
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Data imports
                    </h1>
                    <p className="text-xs text-slate-500">
                        Upload CSV or XLSX files to create consumers or update
                        tariff brackets.
                    </p>
                </div>
            }
        >
            <Head title="Imports" />

            <FlashMessage className="mb-4" />

            {summary && (
                <section className="mb-4 rounded-xl border border-sky-200 bg-sky-50 p-5">
                    <div className="flex flex-wrap items-center gap-4 text-sm">
                        <span className="font-semibold text-sky-900">
                            Import summary
                        </span>
                        <Badge tone="emerald">
                            {summary.imported} imported
                        </Badge>
                        <Badge tone="sky">{summary.updated} updated</Badge>
                        <Badge tone="amber">{summary.skipped} skipped</Badge>
                        <Badge tone={summary.error_count > 0 ? 'rose' : 'slate'}>
                            {summary.error_count} errors
                        </Badge>
                    </div>

                    {summary.errors.length > 0 && (
                        <div className="mt-4 max-h-48 overflow-y-auto rounded-lg border border-rose-200 bg-white p-3">
                            <ul className="space-y-1 text-xs text-rose-700">
                                {summary.errors.map((error, index) => (
                                    <li key={index}>{error}</li>
                                ))}
                            </ul>
                            {summary.error_count > summary.errors.length && (
                                <p className="mt-2 text-xs text-slate-500">
                                    Showing the first {summary.errors.length} of{' '}
                                    {summary.error_count} errors.
                                </p>
                            )}
                        </div>
                    )}
                </section>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <CountCard
                    label="Consumers"
                    value={counts.consumers}
                    hint="Service accounts"
                />
                <CountCard
                    label="Residential tariffs"
                    value={counts.residential_tariffs}
                    hint="Brackets"
                />
                <CountCard
                    label="Commercial tariffs"
                    value={counts.commercial_tariffs}
                    hint="Brackets"
                />
                <CountCard
                    label="Open cycles"
                    value={counts.open_readings}
                    hint="Readings available to import"
                />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-3">
                <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Upload file
                    </h2>
                    <p className="text-xs text-slate-500">
                        Accepted formats: CSV, XLS, XLSX (max 10 MB). The first
                        row must contain column headers.
                    </p>

                    <form onSubmit={submit} className="mt-4 space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label className="text-xs font-medium text-slate-600">
                                    Import type
                                </label>
                                <select
                                    value={data.type}
                                    onChange={(event) =>
                                        setData('type', event.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                >
                                    <option value="consumers">Consumers</option>
                                    <option value="tariffs">Tariffs</option>
                                    <option value="readings">Readings</option>
                                </select>
                                <InputError
                                    message={errors.type}
                                    className="mt-1"
                                />
                            </div>

                            {showTariffOptions && (
                                <div>
                                    <label className="text-xs font-medium text-slate-600">
                                        Tariff type
                                    </label>
                                    <select
                                        value={data.tariff_type}
                                        onChange={(event) =>
                                            setData(
                                                'tariff_type',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    >
                                        <option value="residential">
                                            Residential
                                        </option>
                                        <option value="commercial">
                                            Commercial
                                        </option>
                                    </select>
                                    <InputError
                                        message={errors.tariff_type}
                                        className="mt-1"
                                    />
                                </div>
                            )}
                        </div>

                        <div>
                            <label className="text-xs font-medium text-slate-600">
                                File
                            </label>
                            <input
                                key={inputKey}
                                type="file"
                                accept=".csv,.txt,.xlsx,.xls"
                                onChange={chooseFile}
                                className="mt-1 block w-full rounded-md border border-gray-300 p-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                            />
                            {fileName && (
                                <p className="mt-1 text-xs text-slate-500">
                                    Selected: {fileName}
                                </p>
                            )}
                            <InputError message={errors.file} className="mt-1" />
                        </div>

                        {showConsumerOptions && (
                            <label className="flex items-start gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={data.update_existing}
                                    onChange={(event) =>
                                        setData(
                                            'update_existing',
                                            event.target.checked,
                                        )
                                    }
                                    className="mt-0.5 rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                />
                                <span>
                                    Update existing consumers
                                    <span className="block text-xs text-slate-500">
                                        When unchecked, rows with an existing
                                        account number are skipped.
                                    </span>
                                </span>
                            </label>
                        )}

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
                        >
                            {processing ? 'Importing…' : 'Start import'}
                        </button>
                    </form>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Templates & columns
                    </h2>

                    <div className="mt-4 space-y-4 text-xs text-slate-600">
                        <div>
                            <a
                                href="/imports/template/consumers"
                                className="text-sm font-medium text-sky-600 hover:text-sky-700"
                            >
                                Download consumer template
                            </a>
                            <p className="mt-2 font-mono text-[11px] leading-5 text-slate-500">
                                account_no, name, consumer_type, location,
                                contacts, reader_id, meter_id, is_registered,
                                has_senior_discount, has_franchise_discount,
                                payment_mode, is_active
                            </p>
                            <p className="mt-1 text-slate-500">
                                Required: account_no, name. Flags accept
                                Y/N, 1/0. consumer_type accepts Residential,
                                Commercial, Government (or 1/2/3).
                            </p>
                        </div>

                        <div className="border-t border-slate-100 pt-4">
                            <a
                                href="/imports/template/tariffs"
                                className="text-sm font-medium text-sky-600 hover:text-sky-700"
                            >
                                Download tariff template
                            </a>
                            <p className="mt-2 font-mono text-[11px] leading-5 text-slate-500">
                                consume, rate, bracket, is_shown
                            </p>
                            <p className="mt-1 text-slate-500">
                                Rows are upserted by consume within the selected
                                tariff type.
                            </p>
                        </div>

                        <div className="border-t border-slate-100 pt-4">
                            <a
                                href="/imports/template/readings"
                                className="text-sm font-medium text-sky-600 hover:text-sky-700"
                            >
                                Download reading template
                            </a>
                            <p className="mt-2 font-mono text-[11px] leading-5 text-slate-500">
                                account_no, reading_date, reading, due_date,
                                manual_rate
                            </p>
                            <p className="mt-1 text-slate-500">
                                Each account must have exactly one open cycle.
                                Due date and manual rate are optional; dates
                                accept YYYY-MM-DD or DD-MM-YYYY.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            <section className="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Recent imports
                    </h2>
                    <p className="text-xs text-slate-500">
                        Audit history of uploaded files.
                    </p>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Date</th>
                                <th className="px-5 py-3">Type</th>
                                <th className="px-5 py-3">File</th>
                                <th className="px-5 py-3">By</th>
                                <th className="px-5 py-3 text-right">Created</th>
                                <th className="px-5 py-3 text-right">Updated</th>
                                <th className="px-5 py-3 text-right">Skipped</th>
                                <th className="px-5 py-3 text-right">Errors</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {imports.map((row) => (
                                <tr key={row.id}>
                                    <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                        {row.created_at ?? '—'}
                                    </td>
                                    <td className="px-5 py-3">
                                        <Badge
                                            tone={
                                                row.type === 'consumers'
                                                    ? 'sky'
                                                    : 'violet'
                                            }
                                        >
                                            {row.type_label}
                                        </Badge>
                                    </td>
                                    <td className="max-w-xs truncate px-5 py-3 text-slate-700">
                                        {row.filename}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.user ?? '—'}
                                    </td>
                                    <td className="px-5 py-3 text-right font-medium text-emerald-700">
                                        {row.imported}
                                    </td>
                                    <td className="px-5 py-3 text-right font-medium text-sky-700">
                                        {row.updated}
                                    </td>
                                    <td className="px-5 py-3 text-right text-slate-600">
                                        {row.skipped}
                                    </td>
                                    <td className="px-5 py-3 text-right">
                                        {row.error_count > 0 ? (
                                            <Badge tone="rose">
                                                {row.error_count}
                                            </Badge>
                                        ) : (
                                            <span className="text-xs text-slate-400">
                                                0
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}

                            {imports.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-5 py-10 text-center text-sm text-slate-500"
                                    >
                                        No imports recorded yet.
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

function CountCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: number;
    hint: string;
}) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5">
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                {label}
            </p>
            <p className="mt-2 text-xl font-semibold text-slate-900">
                {value.toLocaleString()}
            </p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
