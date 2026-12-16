import Badge from '@/Components/Badge';
import FlashMessage from '@/Components/FlashMessage';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo, useRef, useState } from 'react';

type ConsumerOption = {
    id: number;
    account_no: string;
    name: string;
    meter_id: string | null;
    reader_id: string | null;
    location: string | null;
    consumer_type?: string | null;
};

type BillRow = {
    id: number;
    billing_month: string | null;
    new_reading_date: string | null;
    consume: number;
    rate: number;
    sc_discount: number;
    ft_discount: number;
    arrears: number;
    installment_balance: number;
    extra_materials: number;
    total_due: number;
    assessed_penalty: number;
    amount_due: number;
    due_date: string | null;
    is_past_due: boolean;
};

type BalanceRow = {
    id: number;
    amount: number;
    recorded_on: string | null;
    credit_tag?: string | null;
    items?: string | null;
};

type RecentPayment = {
    id: number;
    receipt_no: string | null;
    account_no: string | null;
    client_name: string | null;
    amount: number;
    payment_status: string | null;
    paid_at: string | null;
    collected_by: string | null;
};

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 2,
});

export default function CashierIndex({
    search,
    consumerOptions,
    consumer,
    bills,
    receivables,
    deferredCredits,
    recentPayments,
    summary,
}: {
    search: string;
    consumerOptions: ConsumerOption[];
    consumer: ConsumerOption | null;
    bills: BillRow[];
    receivables: BalanceRow[];
    deferredCredits: BalanceRow[];
    recentPayments: RecentPayment[];
    summary: {
        outstanding_count: number;
        outstanding_total: number;
        collected_today: number;
        collections_today: number;
    };
}) {
    const page = usePage();
    const receiptNo = page.props.flash?.receipt_no;
    const receiptOpened = useRef<string | null>(null);

    const [selected, setSelected] = useState<number[]>([]);
    const [tendered, setTendered] = useState('');
    const [penaltyOverride, setPenaltyOverride] = useState('');
    const [balanceTendered, setBalanceTendered] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const walkIn = useForm({
        payer_name: '',
        description: '',
        amount: '',
        tendered: '',
    });

    useEffect(() => {
        if (receiptNo && receiptOpened.current !== receiptNo) {
            receiptOpened.current = receiptNo;
            window.open(`/cashier/receipt/${receiptNo}`, '_blank');
            setSelected([]);
            setTendered('');
            setPenaltyOverride('');
        }
    }, [receiptNo]);

    const toggleBill = (index: number, checked: boolean) => {
        if (checked) {
            setSelected(bills.slice(0, index + 1).map((bill) => bill.id));
        } else {
            setSelected(bills.slice(0, index).map((bill) => bill.id));
        }
    };

    const selectedBills = useMemo(
        () => bills.filter((bill) => selected.includes(bill.id)),
        [bills, selected],
    );

    const lastSelected = selectedBills[selectedBills.length - 1];

    const billingTotal = useMemo(() => {
        const base = selectedBills.reduce((sum, bill) => sum + bill.amount_due, 0);
        const override = Number(penaltyOverride);

        if (
            penaltyOverride !== '' &&
            !Number.isNaN(override) &&
            lastSelected
        ) {
            return base - lastSelected.assessed_penalty + override;
        }

        return base;
    }, [selectedBills, penaltyOverride, lastSelected]);

    const tenderedValue = Number(tendered);
    const billingChange = tenderedValue - billingTotal;
    const canCollectBilling =
        selected.length > 0 &&
        tendered !== '' &&
        !Number.isNaN(tenderedValue) &&
        billingChange >= 0 &&
        !processing;

    const submitBilling = (event: FormEvent) => {
        event.preventDefault();

        if (!canCollectBilling) {
            return;
        }

        if (!window.confirm(`Collect ${peso.format(billingTotal)} for the selected bill(s)?`)) {
            return;
        }

        setProcessing(true);
        router.post(
            '/cashier/collect-billing',
            {
                billing_ids: selected,
                tendered: tenderedValue,
                penalty_override:
                    penaltyOverride === '' ? null : Number(penaltyOverride),
            },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const submitBalance = (
        event: FormEvent,
        url: string,
        key: 'receivable_id' | 'deferred_credit_id',
        row: BalanceRow,
    ) => {
        event.preventDefault();
        const form = event.currentTarget as HTMLFormElement;
        const data = new FormData(form);
        const amount = Number(data.get('amount'));
        const tenderedAmount = Number(data.get('tendered'));

        if (Number.isNaN(amount) || Number.isNaN(tenderedAmount) || tenderedAmount < amount) {
            window.alert('Tendered amount must cover the collection amount.');
            return;
        }

        setProcessing(true);
        router.post(
            url,
            { [key]: row.id, amount, tendered: tenderedAmount },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const submitWalkIn = (event: FormEvent) => {
        event.preventDefault();
        walkIn.post('/cashier/collect-other', {
            preserveScroll: true,
            onSuccess: () => walkIn.reset(),
        });
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        Cashier desk
                    </h1>
                    <p className="text-xs text-slate-500">
                        Collect generated bills, registration fees and other
                        deferred credits, then print the collection receipt.
                    </p>
                </div>
            }
        >
            <Head title="Cashier" />

            <FlashMessage className="mb-4" />

            {receiptNo && (
                <div className="mb-4 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <span>Latest receipt: {receiptNo}</span>
                    <a
                        href={`/cashier/receipt/${receiptNo}`}
                        target="_blank"
                        rel="noreferrer"
                        className="font-medium text-emerald-700 underline hover:text-emerald-900"
                    >
                        Print / reprint receipt
                    </a>
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard
                    label="Bills for collection"
                    value={summary.outstanding_count.toLocaleString()}
                    hint="Generated, unpaid bills"
                />
                <SummaryCard
                    label="Outstanding total"
                    value={peso.format(summary.outstanding_total)}
                    hint="Including assessed penalties"
                />
                <SummaryCard
                    label="Collected today"
                    value={peso.format(summary.collected_today)}
                    hint={`${summary.collections_today} collection(s)`}
                />
                <SummaryCard
                    label="Selected consumer"
                    value={consumer ? consumer.account_no : 'None'}
                    hint={consumer ? consumer.name : 'Search an account below'}
                />
            </div>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white p-5">
                <form action="/cashier" method="get" className="flex flex-wrap items-end gap-2">
                    <div>
                        <label htmlFor="search" className="mb-1 block text-xs font-medium text-slate-600">
                            Account, name or meter
                        </label>
                        <input
                            id="search"
                            name="search"
                            type="search"
                            defaultValue={search}
                            placeholder="e.g. 011-12-001"
                            className="w-72 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <button
                        type="submit"
                        className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700"
                    >
                        Search
                    </button>
                    {consumer && (
                        <Link
                            href="/cashier"
                            className="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Clear
                        </Link>
                    )}
                </form>

                {consumerOptions.length > 0 && !consumer && (
                    <ul className="mt-4 divide-y divide-slate-100">
                        {consumerOptions.map((option) => (
                            <li key={option.id}>
                                <Link
                                    href={`/cashier?consumer_id=${option.id}`}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm hover:bg-slate-50"
                                >
                                    <span className="font-medium text-slate-900">
                                        {option.account_no} — {option.name}
                                    </span>
                                    <span className="text-xs text-slate-500">
                                        Meter {option.meter_id ?? '—'} · {option.reader_id ?? 'No zone'}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {consumer && (
                    <div className="mt-4 flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 px-4 py-3 text-sm">
                        <span className="font-semibold text-slate-900">{consumer.account_no}</span>
                        <span className="text-slate-700">{consumer.name}</span>
                        <Badge tone="sky">{consumer.consumer_type ?? 'Type'}</Badge>
                        <Badge tone="slate">{consumer.reader_id ?? 'No zone'}</Badge>
                        <span className="text-xs text-slate-500">
                            Meter {consumer.meter_id ?? '—'} · {consumer.location ?? ''}
                        </span>
                    </div>
                )}
            </section>

            {consumer && (
                <>
                    <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                        <div className="border-b border-slate-200 px-5 py-4">
                            <h2 className="text-sm font-semibold text-slate-900">
                                Billing collection
                            </h2>
                            <p className="mt-1 text-xs text-slate-500">
                                Bills are settled oldest first. Selecting a bill
                                automatically includes all older unpaid bills.
                            </p>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-200 text-sm">
                                <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="px-4 py-3">Pay</th>
                                        <th className="px-4 py-3">Period</th>
                                        <th className="px-4 py-3 text-right">Used</th>
                                        <th className="px-4 py-3 text-right">Charge</th>
                                        <th className="px-4 py-3 text-right">Balances</th>
                                        <th className="px-4 py-3 text-right">Penalty</th>
                                        <th className="px-4 py-3 text-right">Amount due</th>
                                        <th className="px-4 py-3">Due date</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {bills.map((bill, index) => (
                                        <tr key={bill.id} className={selected.includes(bill.id) ? 'bg-sky-50' : ''}>
                                            <td className="px-4 py-3">
                                                <input
                                                    type="checkbox"
                                                    checked={selected.includes(bill.id)}
                                                    onChange={(event) => toggleBill(index, event.target.checked)}
                                                    className="rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                                />
                                            </td>
                                            <td className="px-4 py-3 font-medium text-slate-900">
                                                {bill.billing_month ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-right">{bill.consume.toFixed(2)}</td>
                                            <td className="px-4 py-3 text-right text-slate-700">
                                                {peso.format(bill.rate)}
                                                <span className="block text-xs text-slate-400">
                                                    SC {peso.format(bill.sc_discount)} · FT {peso.format(bill.ft_discount)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right text-xs text-slate-600">
                                                <p>Arrears {peso.format(bill.arrears)}</p>
                                                <p>Inst. {peso.format(bill.installment_balance)}</p>
                                                {bill.extra_materials > 0 && (
                                                    <p>Materials {peso.format(bill.extra_materials)}</p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {bill.is_past_due ? (
                                                    <span className="font-medium text-rose-600">
                                                        {peso.format(bill.assessed_penalty)}
                                                    </span>
                                                ) : (
                                                    <span className="text-slate-400">—</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold text-slate-900">
                                                {peso.format(bill.amount_due)}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-slate-600">
                                                {bill.due_date ?? '—'}
                                                {bill.is_past_due && (
                                                    <span className="mt-1 block">
                                                        <Badge tone="rose">Past due</Badge>
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                    {bills.length === 0 && (
                                        <tr>
                                            <td colSpan={8} className="px-5 py-10 text-center text-sm text-slate-500">
                                                No generated bills are waiting for this consumer.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <form
                            onSubmit={submitBilling}
                            className="flex flex-wrap items-end gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4"
                        >
                            <div>
                                <label htmlFor="penalty_override" className="mb-1 block text-xs font-medium text-slate-600">
                                    Fine override (newest selected bill)
                                </label>
                                <input
                                    id="penalty_override"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={penaltyOverride}
                                    onChange={(event) => setPenaltyOverride(event.target.value)}
                                    placeholder={
                                        lastSelected
                                            ? `Assessed ${lastSelected.assessed_penalty.toFixed(2)}`
                                            : 'Use assessed penalty'
                                    }
                                    className="w-44 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                />
                            </div>
                            <div>
                                <label htmlFor="tendered" className="mb-1 block text-xs font-medium text-slate-600">
                                    Cash tendered
                                </label>
                                <input
                                    id="tendered"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={tendered}
                                    onChange={(event) => setTendered(event.target.value)}
                                    className="w-44 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                />
                            </div>
                            <div className="text-sm">
                                <p className="text-xs text-slate-500">Total collect</p>
                                <p className="font-semibold text-slate-900">{peso.format(billingTotal)}</p>
                            </div>
                            <div className="text-sm">
                                <p className="text-xs text-slate-500">Change</p>
                                <p className={billingChange >= 0 ? 'font-semibold text-emerald-600' : 'font-semibold text-rose-600'}>
                                    {tendered === '' ? '—' : peso.format(Math.max(0, billingChange))}
                                </p>
                            </div>
                            <button
                                type="submit"
                                disabled={!canCollectBilling}
                                className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                            >
                                Collect payment
                            </button>
                            <p className="w-full text-xs text-slate-500">
                                {selected.length} bill(s) selected. Full payment is required;
                                partial bill payments are not accepted at the desk.
                            </p>
                        </form>
                    </section>

                    <div className="mt-5 grid gap-5 xl:grid-cols-2">
                        <section className="rounded-xl border border-slate-200 bg-white">
                            <div className="border-b border-slate-200 px-5 py-4">
                                <h2 className="text-sm font-semibold text-slate-900">Registration fees</h2>
                                <p className="mt-1 text-xs text-slate-500">Open other receivables for this consumer.</p>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {receivables.map((row) => (
                                    <form
                                        key={row.id}
                                        onSubmit={(event) => submitBalance(event, '/cashier/collect-receivable', 'receivable_id', row)}
                                        className="flex flex-wrap items-end gap-2 px-5 py-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium text-slate-900">#{row.id}</p>
                                            <p className="text-xs text-slate-500">{row.recorded_on ?? 'No date'}</p>
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs text-slate-500">Collect</label>
                                            <input
                                                name="amount"
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                defaultValue={row.amount.toFixed(2)}
                                                required
                                                className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs text-slate-500">Tendered</label>
                                            <input
                                                name="tendered"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={balanceTendered[`receivable-${row.id}`] ?? ''}
                                                onChange={(event) =>
                                                    setBalanceTendered((current) => ({
                                                        ...current,
                                                        [`receivable-${row.id}`]: event.target.value,
                                                    }))
                                                }
                                                required
                                                className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            />
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-40"
                                        >
                                            Collect
                                        </button>
                                        <span className="ml-auto font-semibold text-slate-900">
                                            {peso.format(row.amount)}
                                        </span>
                                    </form>
                                ))}
                                {receivables.length === 0 && (
                                    <p className="px-5 py-6 text-sm text-slate-500">No open registration balances.</p>
                                )}
                            </div>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white">
                            <div className="border-b border-slate-200 px-5 py-4">
                                <h2 className="text-sm font-semibold text-slate-900">Other deferred credits</h2>
                                <p className="mt-1 text-xs text-slate-500">Open deferred credits, including extra materials.</p>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {deferredCredits.map((row) => (
                                    <form
                                        key={row.id}
                                        onSubmit={(event) => submitBalance(event, '/cashier/collect-deferred', 'deferred_credit_id', row)}
                                        className="flex flex-wrap items-end gap-2 px-5 py-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium text-slate-900">
                                                #{row.id} {row.credit_tag && <Badge tone="violet">{row.credit_tag}</Badge>}
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                {row.items ?? '—'} · {row.recorded_on ?? 'No date'}
                                            </p>
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs text-slate-500">Collect</label>
                                            <input
                                                name="amount"
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                defaultValue={row.amount.toFixed(2)}
                                                required
                                                className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs text-slate-500">Tendered</label>
                                            <input
                                                name="tendered"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={balanceTendered[`deferred-${row.id}`] ?? ''}
                                                onChange={(event) =>
                                                    setBalanceTendered((current) => ({
                                                        ...current,
                                                        [`deferred-${row.id}`]: event.target.value,
                                                    }))
                                                }
                                                required
                                                className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            />
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="rounded-md bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-40"
                                        >
                                            Collect
                                        </button>
                                        <span className="ml-auto font-semibold text-slate-900">
                                            {peso.format(row.amount)}
                                        </span>
                                    </form>
                                ))}
                                {deferredCredits.length === 0 && (
                                    <p className="px-5 py-6 text-sm text-slate-500">No open deferred credits.</p>
                                )}
                            </div>
                        </section>
                    </div>
                </>
            )}

            <section className="mt-5 rounded-xl border border-slate-200 bg-white p-5">
                <h2 className="text-sm font-semibold text-slate-900">Other business income</h2>
                <p className="mt-1 text-xs text-slate-500">
                    Walk-in payments with no consumer account, as in the legacy
                    OBI collection.
                </p>
                <form onSubmit={submitWalkIn} className="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <label htmlFor="payer_name" className="mb-1 block text-xs font-medium text-slate-600">
                            Payer name
                        </label>
                        <input
                            id="payer_name"
                            type="text"
                            value={walkIn.data.payer_name}
                            onChange={(event) => walkIn.setData('payer_name', event.target.value)}
                            required
                            className="w-56 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <div>
                        <label htmlFor="description" className="mb-1 block text-xs font-medium text-slate-600">
                            Description
                        </label>
                        <input
                            id="description"
                            type="text"
                            value={walkIn.data.description}
                            onChange={(event) => walkIn.setData('description', event.target.value)}
                            className="w-44 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <div>
                        <label htmlFor="obi_amount" className="mb-1 block text-xs font-medium text-slate-600">
                            Amount
                        </label>
                        <input
                            id="obi_amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            value={walkIn.data.amount}
                            onChange={(event) => walkIn.setData('amount', event.target.value)}
                            required
                            className="w-32 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <div>
                        <label htmlFor="obi_tendered" className="mb-1 block text-xs font-medium text-slate-600">
                            Tendered
                        </label>
                        <input
                            id="obi_tendered"
                            type="number"
                            min="0"
                            step="0.01"
                            value={walkIn.data.tendered}
                            onChange={(event) => walkIn.setData('tendered', event.target.value)}
                            required
                            className="w-32 rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={walkIn.processing}
                        className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-40"
                    >
                        Record income
                    </button>
                </form>
            </section>

            <section className="mt-5 rounded-xl border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h2 className="text-sm font-semibold text-slate-900">Recent collections</h2>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Receipt</th>
                                <th className="px-4 py-3">Account</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3 text-right">Amount</th>
                                <th className="px-4 py-3">Paid</th>
                                <th className="px-4 py-3">By</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {recentPayments.map((payment) => (
                                <tr key={payment.id}>
                                    <td className="px-4 py-3 font-mono text-xs text-slate-700">
                                        {payment.receipt_no ?? `#${payment.id}`}
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-slate-900">{payment.account_no ?? '—'}</p>
                                        <p className="text-xs text-slate-500">{payment.client_name}</p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge tone="emerald">{payment.payment_status ?? '—'}</Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right font-medium text-slate-900">
                                        {peso.format(payment.amount)}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{payment.paid_at ?? '—'}</td>
                                    <td className="px-4 py-3 text-xs text-slate-600">{payment.collected_by ?? '—'}</td>
                                    <td className="px-4 py-3 text-right">
                                        <a
                                            href={`/cashier/receipt/${payment.receipt_no ?? payment.id}`}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="text-xs font-medium text-sky-600 hover:text-sky-700"
                                        >
                                            Receipt PDF
                                        </a>
                                    </td>
                                </tr>
                            ))}
                            {recentPayments.length === 0 && (
                                <tr>
                                    <td colSpan={7} className="px-5 py-8 text-center text-sm text-slate-500">
                                        No collections recorded yet.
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
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
            <p className="mt-2 text-xl font-semibold text-slate-900">{value}</p>
            <p className="mt-1 text-xs text-slate-500">{hint}</p>
        </div>
    );
}
