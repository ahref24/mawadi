import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import Pagination from '@/Components/Pagination';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps, Paginator } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Tariff = {
    id: number;
    consume: number;
    bracket: number | null;
    rate: number;
    is_shown: boolean;
};

type Summary = {
    count: number;
    min: number | null;
    max: number | null;
    average_rate: number;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

export default function TariffsIndex({
    tariffs,
    type,
    types,
    search,
    summary,
}: {
    tariffs: Paginator<Tariff>;
    type: string;
    types: string[];
    search: string;
    summary: Summary;
}) {
    const { auth } = usePage<PageProps>().props;
    const isAdmin = auth.user.role === 'AD';

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Tariff matrix
                    </h1>
                    <p className="text-xs text-slate-500">
                        Per-cubic-meter billing rates for residential and
                        commercial accounts.
                    </p>
                </div>
            }
        >
            <Head title="Tariffs" />

            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard
                    label="Brackets"
                    value={summary.count.toLocaleString()}
                    hint={`${type} tariff`}
                />
                <SummaryCard
                    label="Consumption range"
                    value={`${summary.min ?? 0} – ${summary.max ?? 0} m³`}
                    hint="First to last bracket"
                />
                <SummaryCard
                    label="Average rate"
                    value={peso.format(summary.average_rate)}
                    hint="Across all brackets"
                />
                <SummaryCard
                    label="Visible brackets"
                    value={`${tariffs.data.filter((row) => row.is_shown).length} / ${tariffs.data.length}`}
                    hint="On the current page"
                />
            </div>

            <div className="mt-5 flex flex-wrap items-center gap-2">
                {types.map((option) => (
                    <Link
                        key={option}
                        href={`/tariffs?type=${option}`}
                        className={`rounded-full px-3 py-1.5 text-sm font-medium capitalize ${
                            option === type
                                ? 'bg-slate-900 text-white'
                                : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                        }`}
                    >
                        {option}
                    </Link>
                ))}
            </div>

            {isAdmin && (
                <section className="mt-4 rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Add bracket
                    </h2>
                    <AddTariffForm type={type} />
                </section>
            )}

            <section className="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold capitalize text-slate-900">
                            {type} rates
                        </h2>
                        <p className="text-xs text-slate-500">
                            Rates are applied by consumed cubic meters.
                        </p>
                    </div>

                    <form
                        action="/tariffs"
                        method="get"
                        className="flex items-center gap-2"
                    >
                        <input type="hidden" name="type" value={type} />
                        <input
                            type="search"
                            name="search"
                            defaultValue={search}
                            placeholder="Find m³"
                            className="w-32 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                        <button
                            type="submit"
                            className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700"
                        >
                            Search
                        </button>
                    </form>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Consume (m³)</th>
                                <th className="px-5 py-3">Bracket</th>
                                <th className="px-5 py-3">Rate</th>
                                <th className="px-5 py-3">Visible</th>
                                {isAdmin && (
                                    <th className="px-5 py-3 text-right">
                                        Actions
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {tariffs.data.map((tariff) => (
                                <TariffRow
                                    key={`${tariff.id}-${tariff.rate}-${tariff.bracket}-${tariff.is_shown}`}
                                    tariff={tariff}
                                    type={type}
                                    isAdmin={isAdmin}
                                />
                            ))}

                            {tariffs.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={isAdmin ? 5 : 4}
                                        className="px-5 py-10 text-center text-sm text-slate-500"
                                    >
                                        No tariffs match this search.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={tariffs} />
            </section>
        </AppLayout>
    );
}

function TariffRow({
    tariff,
    type,
    isAdmin,
}: {
    tariff: Tariff;
    type: string;
    isAdmin: boolean;
}) {
    const { data, setData, patch, processing, errors, recentlySuccessful } =
        useForm({
            type,
            consume: String(tariff.consume),
            bracket: tariff.bracket === null ? '' : String(tariff.bracket),
            rate: tariff.rate.toFixed(2),
            is_shown: tariff.is_shown,
        });

    const save = (event: FormEvent) => {
        event.preventDefault();
        patch(`/tariffs/${tariff.id}`, { preserveScroll: true });
    };

    const remove = () => {
        if (
            window.confirm(
                `Delete the ${tariff.consume} m³ bracket? This cannot be undone.`,
            )
        ) {
            router.delete(`/tariffs/${tariff.id}`, { preserveScroll: true });
        }
    };

    return (
        <tr className={recentlySuccessful ? 'bg-emerald-50/50' : undefined}>
            <td className="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-700">
                {tariff.consume}
            </td>

            {isAdmin ? (
                <td className="px-5 py-3">
                    <input
                        type="number"
                        min={0}
                        value={data.bracket}
                        onChange={(event) =>
                            setData('bracket', event.target.value)
                        }
                        className="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    />
                </td>
            ) : (
                <td className="px-5 py-3 text-slate-600">
                    {tariff.bracket ?? '—'}
                </td>
            )}

            {isAdmin ? (
                <td className="px-5 py-3">
                    <div className="flex items-center gap-2">
                        <span className="text-xs text-slate-400">₱</span>
                        <input
                            type="number"
                            min={0}
                            step="0.01"
                            value={data.rate}
                            onChange={(event) =>
                                setData('rate', event.target.value)
                            }
                            className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <InputError message={errors.rate} className="mt-1" />
                </td>
            ) : (
                <td className="px-5 py-3 font-medium text-slate-900">
                    {peso.format(tariff.rate)}
                </td>
            )}

            <td className="px-5 py-3">
                {isAdmin ? (
                    <label className="flex items-center gap-2 text-xs text-slate-600">
                        <input
                            type="checkbox"
                            checked={data.is_shown}
                            onChange={(event) =>
                                setData('is_shown', event.target.checked)
                            }
                            className="rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                        />
                        Shown
                    </label>
                ) : (
                    <Badge tone={tariff.is_shown ? 'emerald' : 'slate'}>
                        {tariff.is_shown ? 'Shown' : 'Hidden'}
                    </Badge>
                )}
            </td>

            {isAdmin && (
                <td className="whitespace-nowrap px-5 py-3 text-right">
                    <button
                        type="button"
                        onClick={save}
                        disabled={processing}
                        className="text-xs font-medium text-sky-600 hover:text-sky-700 disabled:text-slate-400"
                    >
                        Save
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        className="ml-3 text-xs font-medium text-rose-600 hover:text-rose-700"
                    >
                        Delete
                    </button>
                </td>
            )}
        </tr>
    );
}

function AddTariffForm({ type }: { type: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        type,
        consume: '',
        bracket: '',
        rate: '',
        is_shown: true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/tariffs', {
            preserveScroll: true,
            onSuccess: () => reset('consume', 'bracket', 'rate'),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="mt-4 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-5"
        >
            <div>
                <label className="text-xs font-medium text-slate-600">
                    Consume (m³)
                </label>
                <input
                    type="number"
                    min={1}
                    value={data.consume}
                    onChange={(event) => setData('consume', event.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    required
                />
                <InputError message={errors.consume} className="mt-1" />
            </div>

            <div>
                <label className="text-xs font-medium text-slate-600">
                    Bracket
                </label>
                <input
                    type="number"
                    min={0}
                    value={data.bracket}
                    onChange={(event) => setData('bracket', event.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                />
                <InputError message={errors.bracket} className="mt-1" />
            </div>

            <div>
                <label className="text-xs font-medium text-slate-600">
                    Rate
                </label>
                <input
                    type="number"
                    min={0}
                    step="0.01"
                    value={data.rate}
                    onChange={(event) => setData('rate', event.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    required
                />
                <InputError message={errors.rate} className="mt-1" />
            </div>

            <label className="flex items-center gap-2 pb-2 text-sm text-slate-600">
                <input
                    type="checkbox"
                    checked={data.is_shown}
                    onChange={(event) =>
                        setData('is_shown', event.target.checked)
                    }
                    className="rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                />
                Visible to cashiers
            </label>

            <button
                type="submit"
                disabled={processing}
                className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
            >
                Add bracket
            </button>
        </form>
    );
}

function SummaryCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint: string;
}) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5">
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                {label}
            </p>
            <p className="mt-2 text-xl font-semibold text-slate-900">{value}</p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
