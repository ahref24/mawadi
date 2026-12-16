<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Http\Requests\CollectBillingRequest;
use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Payment;
use App\Models\Receivable;
use App\Services\BillingCalculator;
use App\Services\CashierService;
use App\Services\ReceiptPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class CashierController extends Controller
{
    public function __construct(
        private readonly BillingCalculator $calculator,
        private readonly CashierService $cashier,
        private readonly ReceiptPdfService $receipts,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $consumerId = (int) $request->query('consumer_id', 0);

        $options = [];

        if ($search !== '') {
            $options = Consumer::query()
                ->where(function ($query) use ($search) {
                    $query->where('account_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('meter_id', 'like', "%{$search}%");
                })
                ->orderBy('account_no')
                ->limit(10)
                ->get(['id', 'account_no', 'name', 'meter_id', 'reader_id', 'location'])
                ->map(fn (Consumer $consumer) => $this->consumerRow($consumer))
                ->all();
        }

        $consumer = $consumerId > 0
            ? Consumer::query()->find($consumerId)
            : null;

        $bills = [];
        $receivables = [];
        $deferredCredits = [];

        if ($consumer !== null) {
            $bills = Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_FOR_CASHIER)
                ->orderBy('id')
                ->get()
                ->map(fn (Billing $bill) => $this->billRow($bill))
                ->all();

            $receivables = Receivable::query()
                ->where('consumer_id', $consumer->id)
                ->open()
                ->orderBy('id')
                ->get(['id', 'amount', 'recorded_on'])
                ->map(fn (Receivable $row) => [
                    'id' => $row->id,
                    'amount' => (float) $row->amount,
                    'recorded_on' => $row->recorded_on?->toDateString(),
                ])
                ->all();

            $deferredCredits = DeferredCredit::query()
                ->where('consumer_id', $consumer->id)
                ->open()
                ->orderBy('id')
                ->get(['id', 'amount', 'credit_tag', 'items', 'recorded_on'])
                ->map(fn (DeferredCredit $row) => [
                    'id' => $row->id,
                    'amount' => (float) $row->amount,
                    'credit_tag' => $row->credit_tag,
                    'items' => $row->items,
                    'recorded_on' => $row->recorded_on?->toDateString(),
                ])
                ->all();
        }

        $outstanding = Billing::query()->where('status', Billing::STATUS_FOR_CASHIER)->get();

        return Inertia::render('Cashier/Index', [
            'search' => $search,
            'consumerOptions' => $options,
            'consumer' => $consumer !== null ? $this->consumerRow($consumer) : null,
            'bills' => $bills,
            'receivables' => $receivables,
            'deferredCredits' => $deferredCredits,
            'recentPayments' => Payment::query()
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'receipt_no', 'account_no', 'client_name', 'amount', 'payment_status', 'paid_at', 'collected_by'])
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'receipt_no' => $payment->receipt_no,
                    'account_no' => $payment->account_no,
                    'client_name' => $payment->client_name,
                    'amount' => (float) $payment->amount,
                    'payment_status' => $payment->payment_status,
                    'paid_at' => $payment->paid_at?->format('M d, Y H:i'),
                    'collected_by' => $payment->collected_by,
                ])
                ->all(),
            'summary' => [
                'outstanding_count' => $outstanding->count(),
                'outstanding_total' => round($outstanding->sum(
                    fn (Billing $bill) => $this->calculator->calculateStored($bill)->totalNow,
                ), 2),
                'collected_today' => round((float) Payment::query()
                    ->whereDate('paid_on', today())
                    ->sum('amount'), 2),
                'collections_today' => Payment::query()->whereDate('paid_on', today())->count(),
            ],
        ]);
    }

    public function collectBilling(CollectBillingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $first = Billing::query()->find($data['billing_ids'][0]);

        if ($first === null || $first->consumer === null) {
            return back()->with('error', 'Selected bill was not found.');
        }

        try {
            $payments = $this->cashier->collectBillings(
                $request->user(),
                $first->consumer,
                $data['billing_ids'],
                (float) $data['tendered'],
                isset($data['penalty_override']) ? (float) $data['penalty_override'] : null,
            );
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $receiptNo = $payments->first()->receipt_no;

        return back()
            ->with('success', "Payment recorded. Receipt {$receiptNo}.")
            ->with('receipt_no', $receiptNo);
    }

    public function collectReceivable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'receivable_id' => ['required', 'integer', 'exists:receivables,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'tendered' => ['required', 'numeric', 'min:0'],
        ]);

        $receivable = Receivable::query()->findOrFail($data['receivable_id']);

        try {
            $payment = $this->cashier->collectReceivable(
                $request->user(),
                $receivable,
                (float) $data['amount'],
                (float) $data['tendered'],
            );
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()
            ->with('success', "Registration payment recorded. Receipt {$payment->receipt_no}.")
            ->with('receipt_no', $payment->receipt_no);
    }

    public function collectDeferred(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'deferred_credit_id' => ['required', 'integer', 'exists:deferred_credits,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'tendered' => ['required', 'numeric', 'min:0'],
        ]);

        $credit = DeferredCredit::query()->findOrFail($data['deferred_credit_id']);

        try {
            $payment = $this->cashier->collectDeferredCredit(
                $request->user(),
                $credit,
                (float) $data['amount'],
                (float) $data['tendered'],
            );
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()
            ->with('success', "Deferred credit payment recorded. Receipt {$payment->receipt_no}.")
            ->with('receipt_no', $payment->receipt_no);
    }

    public function collectOther(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payer_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'tendered' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $payment = $this->cashier->collectOtherIncome(
                $request->user(),
                $data['payer_name'],
                (float) $data['amount'],
                (float) $data['tendered'],
                $data['description'] ?? null,
            );
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()
            ->with('success', "Other income recorded. Receipt {$payment->receipt_no}.")
            ->with('receipt_no', $payment->receipt_no);
    }

    public function receipt(string $key): HttpResponse
    {
        $payment = ctype_digit($key)
            ? Payment::query()->find($key)
            : Payment::query()->where('receipt_no', $key)->oldest('id')->first();

        abort_if($payment === null, 404, 'Receipt not found.');

        $pdf = $this->receipts->render($payment);
        $filename = 'receipt-'.($payment->receipt_no ?: $payment->id).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function consumerRow(Consumer $consumer): array
    {
        return [
            'id' => $consumer->id,
            'account_no' => $consumer->account_no,
            'name' => $consumer->name,
            'meter_id' => $consumer->meter_id,
            'reader_id' => $consumer->reader_id,
            'location' => $consumer->location,
            'consumer_type' => $consumer->consumer_type,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function billRow(Billing $bill): array
    {
        $calculation = $this->calculator->calculateStored($bill);

        return [
            'id' => $bill->id,
            'billing_month' => $bill->new_reading_date?->format('M Y'),
            'new_reading_date' => $bill->new_reading_date?->toDateString(),
            'consume' => (float) $bill->consume,
            'rate' => $calculation->rate,
            'sc_discount' => $calculation->scDiscount,
            'ft_discount' => $calculation->ftDiscount,
            'arrears' => $calculation->arrears,
            'installment_balance' => $calculation->installmentBalance,
            'extra_materials' => $calculation->extraMaterials,
            'total_due' => $calculation->totalDue,
            'assessed_penalty' => $calculation->assessedPenalty,
            'amount_due' => $calculation->totalNow,
            'due_date' => $bill->due_date?->toDateString(),
            'is_past_due' => $bill->due_date !== null && $bill->due_date->lt(today()),
        ];
    }
}
