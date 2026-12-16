import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Material = {
    id: number;
    code: string | null;
    name: string;
    amount: number;
    is_shown: boolean;
};

type StockBalance = { material_name: string; quantity: number };
type StockEntry = {
    id: number;
    material_name: string;
    quantity: number;
    recorded_on: string | null;
    exported: boolean;
};
type EmatCredit = {
    id: number;
    consumer_id: number | null;
    account_no: string | null;
    consumer_name: string | null;
    amount: number;
    items: string | null;
    recorded_on: string | null;
    installment_amount: number | null;
    installment_count: number | null;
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

export default function MaterialsIndex({
    materials,
    stockBalances,
    stockEntries,
    ematCredits,
    search,
    consumerOptions,
    consumer,
}: {
    materials: Material[];
    stockBalances: StockBalance[];
    stockEntries: StockEntry[];
    ematCredits: EmatCredit[];
    search: string;
    consumerOptions: ConsumerOption[];
    consumer: ConsumerOption | null;
}) {
    const user = usePage().props.auth.user;
    const isAdmin = user.role === 'AD';
    const [processing, setProcessing] = useState(false);

    const catalogForm = useForm({ code: '', name: '', amount: '', is_shown: true });
    const stockForm = useForm({
        material_name: materials[0]?.name ?? '',
        quantity: '',
        recorded_on: '',
    });
    const chargeForm = useForm({
        consumer_id: consumer?.id ?? 0,
        material_id: materials.find((m) => m.is_shown)?.id ?? 0,
        amount: '',
    });

    const selectedMaterial = materials.find((m) => m.id === chargeForm.data.material_id);

    const submitCatalog = (event: FormEvent) => {
        event.preventDefault();
        catalogForm.post('/materials', {
            preserveScroll: true,
            onSuccess: () => catalogForm.reset(),
        });
    };

    const submitStock = (event: FormEvent) => {
        event.preventDefault();
        stockForm.post('/materials/stock', {
            preserveScroll: true,
            onSuccess: () => stockForm.reset('quantity'),
        });
    };

    const submitCharge = (event: FormEvent) => {
        event.preventDefault();

        if (!window.confirm('Charge these extra materials to the consumer? The amount is split over the next three bills.')) {
            return;
        }

        chargeForm.post('/materials/charge-extra', {
            preserveScroll: true,
            onSuccess: () => chargeForm.reset('amount'),
        });
    };

    const patchMaterial = (event: FormEvent, id: number) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget as HTMLFormElement);

        setProcessing(true);
        router.patch(
            `/materials/${id}`,
            {
                code: String(form.get('code') ?? ''),
                name: String(form.get('name') ?? ''),
                amount: Number(form.get('amount')),
                is_shown: form.get('is_shown') === '1',
            },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const hideMaterial = (material: Material) => {
        if (!window.confirm(`Hide ${material.name} from the catalog?`)) {
            return;
        }

        setProcessing(true);
        router.delete(`/materials/${material.id}`, {
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        });
    };

    const voidStock = (entry: StockEntry) => {
        if (!window.confirm('Void this stock entry?')) {
            return;
        }

        router.patch(`/materials/stock/${entry.id}/void`, {}, { preserveScroll: true });
    };

    const voidEmat = (credit: EmatCredit) => {
        if (!window.confirm('Void this extra-materials charge and its installment plan?')) {
            return;
        }

        router.patch(`/materials/emat/${credit.id}/void`, {}, { preserveScroll: true });
    };

    const ematTotal = ematCredits.reduce((sum, credit) => sum + credit.amount, 0);

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">Materials</h1>
                    <p className="text-xs text-slate-500">
                        Material catalog, stock ledger and extra-materials
                        charges split over three bills.
                    </p>
                </div>
            }
        >
            <Head title="Materials" />
            <FlashMessage className="mb-4" />

            <div className="grid gap-4 sm:grid-cols-3">
                <SummaryCard label="Catalog items" value={materials.length.toLocaleString()} hint={`${materials.filter((m) => m.is_shown).length} available for charging`} />
                <SummaryCard label="Stocked materials" value={stockBalances.length.toLocaleString()} hint="Materials with stock entries" />
                <SummaryCard label="Open EMAT charges" value={peso.format(ematTotal)} hint={`${ematCredits.length} charge(s) being collected`} />
            </div>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">Extra materials charge</h2>
                    <p className="mt-1 text-xs text-slate-500">
                        Creates an EMAT deferred credit. One third of the amount
                        is added to each of the next three generated bills.
                    </p>
                </div>
                <div className="p-5">
                    <form action="/materials" method="get" className="flex flex-wrap items-end gap-2">
                        <div>
                            <label htmlFor="charge-search" className="mb-1 block text-xs font-medium text-slate-600">
                                Consumer account, name or meter
                            </label>
                            <input
                                id="charge-search"
                                name="search"
                                type="search"
                                defaultValue={search}
                                className={`w-72 ${inputClass}`}
                            />
                        </div>
                        <button type="submit" className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700">
                            Search
                        </button>
                    </form>

                    {consumerOptions.length > 0 && !consumer && (
                        <ul className="mt-3 divide-y divide-slate-100">
                            {consumerOptions.map((option) => (
                                <li key={option.id}>
                                    <Link
                                        href={`/materials?consumer_id=${option.id}`}
                                        className="flex flex-wrap justify-between gap-2 py-2 text-sm hover:bg-slate-50"
                                    >
                                        <span className="font-medium text-slate-900">{option.account_no} — {option.name}</span>
                                        <span className="text-xs text-slate-500">Meter {option.meter_id ?? '—'} · {option.reader_id ?? 'No zone'}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}

                    {consumer ? (
                        <form onSubmit={submitCharge} className="mt-4 flex flex-wrap items-end gap-3">
                            <div className="rounded-lg bg-slate-50 px-4 py-2 text-sm">
                                <span className="font-semibold text-slate-900">{consumer.account_no}</span>{' '}
                                <span className="text-slate-600">{consumer.name}</span>
                            </div>
                            <div>
                                <label htmlFor="charge-material" className="mb-1 block text-xs font-medium text-slate-600">Material</label>
                                <select
                                    id="charge-material"
                                    value={chargeForm.data.material_id}
                                    onChange={(event) => chargeForm.setData('material_id', Number(event.target.value))}
                                    className={inputClass}
                                >
                                    {materials.filter((m) => m.is_shown).map((material) => (
                                        <option key={material.id} value={material.id}>
                                            {material.name} ({peso.format(material.amount)})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="charge-amount" className="mb-1 block text-xs font-medium text-slate-600">Amount</label>
                                <input
                                    id="charge-amount"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={chargeForm.data.amount}
                                    onChange={(event) => chargeForm.setData('amount', event.target.value)}
                                    placeholder={selectedMaterial ? selectedMaterial.amount.toFixed(2) : ''}
                                    className={`w-36 ${inputClass}`}
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={chargeForm.processing || materials.filter((m) => m.is_shown).length === 0}
                                className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                            >
                                Charge consumer
                            </button>
                        </form>
                    ) : (
                        <p className="mt-3 text-sm text-slate-500">Search and select a consumer to charge extra materials.</p>
                    )}
                </div>

                <div className="overflow-x-auto border-t border-slate-200">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Consumer</th>
                                <th className="px-4 py-3">Material</th>
                                <th className="px-4 py-3 text-right">Charge</th>
                                <th className="px-4 py-3 text-right">Installment</th>
                                <th className="px-4 py-3 text-right">Progress</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {ematCredits.map((credit) => (
                                <tr key={credit.id}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">{credit.account_no} — {credit.consumer_name}</p>
                                        <p className="text-xs text-slate-500">{credit.recorded_on ?? ''}</p>
                                    </td>
                                    <td className="px-4 py-3">{credit.items ?? '—'}</td>
                                    <td className="px-4 py-3 text-right font-medium text-slate-900">{peso.format(credit.amount)}</td>
                                    <td className="px-4 py-3 text-right">
                                        {credit.installment_amount !== null ? peso.format(credit.installment_amount) : '—'}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {credit.installment_count !== null ? `${credit.installment_count} / 3 bills` : 'Paid in full at desk'}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="flex justify-end gap-3">
                                            {credit.consumer_id && (
                                                <Link href={`/cashier?consumer_id=${credit.consumer_id}`} className="text-xs font-medium text-sky-600 hover:text-sky-700">
                                                    Collect at desk
                                                </Link>
                                            )}
                                            {isAdmin && (
                                                <button type="button" onClick={() => voidEmat(credit)} className="text-xs font-medium text-rose-600 hover:text-rose-700">
                                                    Void
                                                </button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {ematCredits.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="px-5 py-8 text-center text-sm text-slate-500">No open extra-materials charges.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </section>

            <div className="mt-5 grid gap-5 xl:grid-cols-2">
                <section className="rounded-xl border border-slate-200 bg-white">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-sm font-semibold text-slate-900">Material catalog</h2>
                    </div>

                    {isAdmin && (
                        <form onSubmit={submitCatalog} className="flex flex-wrap items-end gap-2 border-b border-slate-200 px-5 py-4">
                            <div>
                                <label htmlFor="mat-code" className="mb-1 block text-xs text-slate-500">Code</label>
                                <input id="mat-code" value={catalogForm.data.code} onChange={(e) => catalogForm.setData('code', e.target.value)} className={`w-28 ${inputClass}`} />
                            </div>
                            <div>
                                <label htmlFor="mat-name" className="mb-1 block text-xs text-slate-500">Name</label>
                                <input id="mat-name" value={catalogForm.data.name} onChange={(e) => catalogForm.setData('name', e.target.value)} required className={`w-44 ${inputClass}`} />
                            </div>
                            <div>
                                <label htmlFor="mat-amount" className="mb-1 block text-xs text-slate-500">Amount</label>
                                <input id="mat-amount" type="number" min="0" step="0.01" value={catalogForm.data.amount} onChange={(e) => catalogForm.setData('amount', e.target.value)} required className={`w-32 ${inputClass}`} />
                            </div>
                            <label className="flex items-center gap-2 pb-2 text-sm text-slate-600">
                                <input type="checkbox" checked={catalogForm.data.is_shown} onChange={(e) => catalogForm.setData('is_shown', e.target.checked)} className="rounded border-gray-300 text-sky-600 focus:ring-sky-500" />
                                Shown
                            </label>
                            <button type="submit" disabled={catalogForm.processing} className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-40">
                                Add material
                            </button>
                        </form>
                    )}

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Material</th>
                                    <th className="px-4 py-3 text-right">Amount</th>
                                    <th className="px-4 py-3 text-right">Stock</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {materials.map((material) => {
                                    const balance = stockBalances.find((b) => b.material_name === material.name || b.material_name === material.code)?.quantity;

                                    return (
                                        <tr key={material.id}>
                                            <td className="px-4 py-3">
                                                <p className="font-medium text-slate-900">{material.name}</p>
                                                <p className="text-xs text-slate-500">{material.code ?? 'No code'}</p>
                                                {!material.is_shown && <span className="mt-1 inline-block"><Badge tone="slate">Hidden</Badge></span>}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {isAdmin ? (
                                                    <form id={`mat-${material.id}`} onSubmit={(e) => patchMaterial(e, material.id)} className="flex items-center justify-end gap-1">
                                                        <input name="code" defaultValue={material.code ?? ''} className={`w-24 ${inputClass}`} aria-label="Code" />
                                                        <input name="name" defaultValue={material.name} required className={`w-32 ${inputClass}`} aria-label="Name" />
                                                        <input name="amount" type="number" min="0" step="0.01" defaultValue={material.amount.toFixed(2)} required className={`w-24 ${inputClass}`} aria-label="Amount" />
                                                        <input type="hidden" name="is_shown" value={material.is_shown ? '1' : '0'} />
                                                        <button type="submit" disabled={processing} className="text-xs font-medium text-sky-600 hover:text-sky-700">Save</button>
                                                    </form>
                                                ) : (
                                                    peso.format(material.amount)
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">{balance !== undefined ? balance.toLocaleString() : '—'}</td>
                                            <td className="px-4 py-3 text-right">
                                                {isAdmin && material.is_shown && (
                                                    <button type="button" onClick={() => hideMaterial(material)} className="text-xs font-medium text-rose-600 hover:text-rose-700">
                                                        Hide
                                                    </button>
                                                )}
                                                {isAdmin && !material.is_shown && (
                                                    <button
                                                        type="button"
                                                        disabled={processing}
                                                        onClick={(event) => {
                                                            event.preventDefault();
                                                            setProcessing(true);
                                                            router.patch(`/materials/${material.id}`, {
                                                                code: material.code ?? '',
                                                                name: material.name,
                                                                amount: material.amount,
                                                                is_shown: true,
                                                            }, { preserveScroll: true, onFinish: () => setProcessing(false) });
                                                        }}
                                                        className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                                    >
                                                        Show
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {materials.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-5 py-8 text-center text-sm text-slate-500">No materials in the catalog yet.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white">
                    <div className="border-b border-slate-200 px-5 py-4">
                        <h2 className="text-sm font-semibold text-slate-900">Stock ledger</h2>
                        <p className="mt-1 text-xs text-slate-500">Positive entries add stock; negative entries remove it. Balances are the sum of active entries.</p>
                    </div>

                    {isAdmin && (
                        <form onSubmit={submitStock} className="flex flex-wrap items-end gap-2 border-b border-slate-200 px-5 py-4">
                            <div>
                                <label htmlFor="stock-material" className="mb-1 block text-xs text-slate-500">Material</label>
                                <select id="stock-material" value={stockForm.data.material_name} onChange={(e) => stockForm.setData('material_name', e.target.value)} className={inputClass}>
                                    {materials.map((material) => (
                                        <option key={material.id} value={material.name}>{material.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="stock-qty" className="mb-1 block text-xs text-slate-500">Quantity</label>
                                <input id="stock-qty" type="number" step="0.01" value={stockForm.data.quantity} onChange={(e) => stockForm.setData('quantity', e.target.value)} required className={`w-28 ${inputClass}`} />
                            </div>
                            <div>
                                <label htmlFor="stock-date" className="mb-1 block text-xs text-slate-500">Date</label>
                                <input id="stock-date" type="date" value={stockForm.data.recorded_on} onChange={(e) => stockForm.setData('recorded_on', e.target.value)} className={inputClass} />
                            </div>
                            <button type="submit" disabled={stockForm.processing} className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-40">
                                Record entry
                            </button>
                        </form>
                    )}

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Material</th>
                                    <th className="px-4 py-3 text-right">Qty</th>
                                    <th className="px-4 py-3">Date</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {stockEntries.map((entry) => (
                                    <tr key={entry.id} className={entry.exported ? '' : 'opacity-50'}>
                                        <td className="px-4 py-3">{entry.material_name}</td>
                                        <td className="px-4 py-3 text-right font-medium text-slate-900">{entry.quantity.toLocaleString()}</td>
                                        <td className="px-4 py-3 text-xs text-slate-600">{entry.recorded_on ?? '—'}</td>
                                        <td className="px-4 py-3 text-right">
                                            {isAdmin && entry.exported && (
                                                <button type="button" onClick={() => voidStock(entry)} className="text-xs font-medium text-rose-600 hover:text-rose-700">
                                                    Void
                                                </button>
                                            )}
                                            {!entry.exported && <Badge tone="slate">Voided</Badge>}
                                        </td>
                                    </tr>
                                ))}
                                {stockEntries.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-5 py-8 text-center text-sm text-slate-500">No stock entries recorded.</td>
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

function SummaryCard({ label, value, hint }: { label: string; value: string; hint: string }) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-5">
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
            <p className="mt-2 text-xl font-semibold text-slate-900">{value}</p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
