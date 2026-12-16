<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Payment;
use App\Models\Receivable;
use App\Services\BillingCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function __construct(private readonly BillingCalculator $calculator) {}

    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $collector = trim((string) $request->query('collector', ''));
        $zone = trim((string) $request->query('zone', ''));
        $search = trim((string) $request->query('search', ''));

        $collections = $this->collectionQuery($from, $to, $collector);

        $byStatus = (clone $collections)
            ->selectRaw('payment_status, SUM(amount) as total, COUNT(*) as total_count')
            ->groupBy('payment_status')
            ->orderBy('payment_status')
            ->get()
            ->map(fn (Payment $row) => [
                'payment_status' => $row->payment_status ?: '—',
                'total' => round((float) $row->total, 2),
                'count' => (int) $row->total_count,
            ])
            ->all();

        $collectionRows = (clone $collections)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(50, ['*'], 'collections_page')
            ->withQueryString()
            ->through(fn (Payment $payment) => $this->paymentRow($payment));

        $outstandingIds = $this->outstandingConsumerIds();

        $outstanding = Consumer::query()
            ->whereIn('id', $outstandingIds)
            ->when($zone !== '', fn ($query) => $query->where('reader_id', $zone))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('meter_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('account_no')
            ->paginate(25, ['*'], 'outstanding_page')
            ->withQueryString()
            ->through(fn (Consumer $consumer) => $this->outstandingRow($consumer));

        $outstandingGrandTotal = round(
            Billing::query()
                ->whereIn('status', [Billing::STATUS_FOR_CASHIER, Billing::STATUS_DISCONNECTED])
                ->get()
                ->sum(fn (Billing $bill) => $this->calculator->calculateStored($bill)->totalNow)
            + (float) Receivable::query()->open()->sum('amount')
            + (float) DeferredCredit::query()->open()->sum('amount'),
            2,
        );

        return Inertia::render('Reports/Index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'collector' => $collector,
            'collectors' => Payment::query()
                ->whereNotNull('collected_by')
                ->distinct()
                ->orderBy('collected_by')
                ->pluck('collected_by')
                ->all(),
            'collectionsByStatus' => $byStatus,
            'collections' => $collectionRows,
            'collectionsSummary' => [
                'total' => round((float) (clone $collections)->sum('amount'), 2),
                'count' => (clone $collections)->count(),
            ],
            'outstanding' => $outstanding,
            'zone' => $zone,
            'search' => $search,
            'zones' => Consumer::query()
                ->whereNotNull('reader_id')
                ->where('reader_id', '!=', '')
                ->distinct()
                ->orderBy('reader_id')
                ->pluck('reader_id')
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->values()
                ->all(),
            'summary' => [
                'outstanding_consumers' => $outstandingIds->count(),
                'outstanding_total' => round($outstandingGrandTotal, 2),
                'receivables_open_total' => round((float) Receivable::query()->open()->sum('amount'), 2),
                'deferred_open_total' => round((float) DeferredCredit::query()->open()->sum('amount'), 2),
            ],
        ]);
    }

    public function collectionsCsv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $collector = trim((string) $request->query('collector', ''));

        $query = $this->collectionQuery($from, $to, $collector)
            ->orderBy('paid_at')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Account', 'Name', 'Type', 'Amount', 'Tendered', 'Change', 'Collector', 'Paid']);

            $query->chunk(500, function ($payments) use ($out) {
                foreach ($payments as $payment) {
                    $row = $this->paymentRow($payment);
                    fputcsv($out, [
                        $row['receipt_no'],
                        $row['account_no'],
                        $row['client_name'],
                        $row['payment_status'],
                        $row['amount'],
                        $row['tendered_amount'],
                        $row['change_amount'],
                        $row['collected_by'],
                        $row['paid_at'],
                    ]);
                }
            });

            fclose($out);
        }, 'collections-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $fromInput = trim((string) $request->query('from', ''));
        $toInput = trim((string) $request->query('to', ''));

        $from = $fromInput !== '' ? Carbon::parse($fromInput)->startOfDay() : today();
        $to = $toInput !== '' ? Carbon::parse($toInput)->startOfDay() : today();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function collectionQuery(Carbon $from, Carbon $to, string $collector): Builder
    {
        return Payment::query()
            ->with('consumer')
            ->where('exported', true)
            ->whereDate('paid_on', '>=', $from->toDateString())
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->when($collector !== '', fn ($query) => $query->where('collected_by', $collector));
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentRow(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'receipt_no' => $payment->receipt_no ?? ('#'.$payment->id),
            'account_no' => $payment->account_no,
            'client_name' => $payment->client_name ?: $payment->consumer?->name,
            'payment_status' => $payment->payment_status,
            'amount' => (float) $payment->amount,
            'tendered_amount' => $payment->tendered_amount !== null ? (float) $payment->tendered_amount : null,
            'change_amount' => $payment->change_amount !== null ? (float) $payment->change_amount : null,
            'collected_by' => $payment->collected_by,
            'paid_at' => $payment->paid_at?->format('M d, Y H:i'),
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function outstandingConsumerIds(): Collection
    {
        $fromBills = Billing::query()
            ->whereIn('status', [Billing::STATUS_FOR_CASHIER, Billing::STATUS_DISCONNECTED])
            ->whereNotNull('consumer_id')
            ->pluck('consumer_id');

        $fromReceivables = Receivable::query()->open()->whereNotNull('consumer_id')->pluck('consumer_id');
        $fromDeferred = DeferredCredit::query()->open()->whereNotNull('consumer_id')->pluck('consumer_id');

        return $fromBills->merge($fromReceivables)->merge($fromDeferred)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function outstandingRow(Consumer $consumer): array
    {
        $bills = Billing::query()
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', [Billing::STATUS_FOR_CASHIER, Billing::STATUS_DISCONNECTED])
            ->orderBy('due_date')
            ->get();

        $billsTotal = round($bills->sum(
            fn (Billing $bill) => $this->calculator->calculateStored($bill)->totalNow,
        ), 2);

        $receivablesTotal = round((float) Receivable::query()
            ->where('consumer_id', $consumer->id)->open()->sum('amount'), 2);

        $deferredTotal = round((float) DeferredCredit::query()
            ->where('consumer_id', $consumer->id)->open()->sum('amount'), 2);

        return [
            'id' => $consumer->id,
            'account_no' => $consumer->account_no,
            'name' => $consumer->name,
            'reader_id' => $consumer->reader_id,
            'meter_id' => $consumer->meter_id,
            'bills_count' => $bills->count(),
            'bills_total' => $billsTotal,
            'oldest_due_date' => $bills->first()?->due_date?->toDateString(),
            'is_disconnected' => $bills->contains(fn (Billing $bill) => $bill->status === Billing::STATUS_DISCONNECTED),
            'receivables_total' => $receivablesTotal,
            'deferred_total' => $deferredTotal,
            'grand_total' => round($billsTotal + $receivablesTotal + $deferredTotal, 2),
        ];
    }
}
