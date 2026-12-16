<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\Consumer;
use App\Services\BillingCalculator;
use App\Services\CashierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DisconnectionController extends Controller
{
    public function __construct(
        private readonly BillingCalculator $calculator,
        private readonly CashierService $cashier,
    ) {}

    public function index(Request $request): Response
    {
        $zone = trim((string) $request->query('zone', ''));
        $search = trim((string) $request->query('search', ''));
        $cutoff = now()->subMonths(2)->toDateString();

        $eligibleIds = Billing::query()
            ->where('status', Billing::STATUS_FOR_CASHIER)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $cutoff)
            ->distinct()
            ->pluck('consumer_id');

        $eligible = Consumer::query()
            ->whereIn('id', $eligibleIds)
            ->when($zone !== '', fn ($query) => $query->where('reader_id', $zone))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('meter_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('reader_id')
            ->orderBy('account_no')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Consumer $consumer) => $this->row($consumer, [
                Billing::STATUS_FOR_CASHIER,
            ], $cutoff, onlyOverdue: true));

        $disconnectedIds = Billing::query()
            ->where('status', Billing::STATUS_DISCONNECTED)
            ->distinct()
            ->pluck('consumer_id');

        $disconnected = Consumer::query()
            ->whereIn('id', $disconnectedIds)
            ->when($zone !== '', fn ($query) => $query->where('reader_id', $zone))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('meter_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('reader_id')
            ->orderBy('account_no')
            ->limit(50)
            ->get()
            ->map(fn (Consumer $consumer) => $this->row($consumer, [
                Billing::STATUS_DISCONNECTED,
            ], $cutoff, onlyOverdue: false))
            ->all();

        return Inertia::render('Disconnections/Index', [
            'eligible' => $eligible,
            'disconnected' => $disconnected,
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
            'cutoff_months' => 2,
            'reconnection_fee' => 100,
        ]);
    }

    public function disconnect(Consumer $consumer): RedirectResponse
    {
        $count = $this->cashier->markDisconnected($consumer);

        if ($count === 0) {
            return back()->with('error', 'No long-overdue bills are ready for disconnection.');
        }

        return back()->with('success', "{$count} bill(s) marked disconnected for {$consumer->account_no}.");
    }

    public function reconnect(Request $request, Consumer $consumer): RedirectResponse
    {
        $data = $request->validate([
            'tendered' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $payment = $this->cashier->reconnect($request->user(), $consumer, (float) $data['tendered']);
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()
            ->with('success', "Reconnected {$consumer->account_no}. Receipt {$payment->receipt_no}.")
            ->with('receipt_no', $payment->receipt_no);
    }

    /**
     * @param  list<string>  $statuses
     * @return array<string, mixed>
     */
    private function row(Consumer $consumer, array $statuses, string $cutoff, bool $onlyOverdue): array
    {
        $bills = Billing::query()
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', $statuses)
            ->when($onlyOverdue, fn ($query) => $query
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $cutoff))
            ->orderBy('due_date')
            ->get();

        return [
            'id' => $consumer->id,
            'account_no' => $consumer->account_no,
            'name' => $consumer->name,
            'location' => $consumer->location,
            'reader_id' => $consumer->reader_id,
            'meter_id' => $consumer->meter_id,
            'bill_count' => $bills->count(),
            'oldest_due_date' => $bills->first()?->due_date?->toDateString(),
            'total_due' => round($bills->sum(
                fn (Billing $bill) => $this->calculator->calculateStored($bill)->totalNow,
            ), 2),
        ];
    }
}
