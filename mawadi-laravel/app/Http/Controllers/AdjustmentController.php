<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Http\Requests\AdjustBillingRequest;
use App\Models\Billing;
use App\Models\BillingAdjustment;
use App\Services\AdjustmentService;
use App\Services\BillingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdjustmentController extends Controller
{
    public function __construct(
        private readonly BillingCalculator $calculator,
        private readonly AdjustmentService $adjustments,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'unpaid');
        $statuses = in_array($status, [
            Billing::STATUS_PENDING,
            Billing::STATUS_FOR_CASHIER,
            Billing::STATUS_DISCONNECTED,
            Billing::STATUS_PAID,
            Billing::STATUS_OPEN,
        ], true) ? [$status] : [
            Billing::STATUS_PENDING,
            Billing::STATUS_FOR_CASHIER,
            Billing::STATUS_DISCONNECTED,
        ];

        $search = trim((string) $request->query('search', ''));

        $billings = Billing::query()
            ->with('consumer')
            ->whereIn('status', $statuses)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('meter_id', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Billing $bill) => $this->row($bill));

        $selected = null;
        $history = [];

        $billingId = (int) $request->query('billing_id', 0);

        if ($billingId > 0) {
            $billing = Billing::query()->with('consumer')->find($billingId);

            if ($billing !== null) {
                $selected = [
                    ...$this->row($billing),
                    'prev_reading' => (float) $billing->prev_reading,
                    'new_reading' => (float) $billing->new_reading,
                    'prev_reading_date' => $billing->prev_reading_date?->toDateString(),
                    'new_reading_date' => $billing->new_reading_date?->toDateString(),
                ];

                $history = BillingAdjustment::query()
                    ->where('billing_id', $billing->id)
                    ->orderByDesc('id')
                    ->limit(20)
                    ->get()
                    ->map(fn (BillingAdjustment $adjustment) => [
                        'id' => $adjustment->id,
                        'username' => $adjustment->username,
                        'reason' => $adjustment->reason,
                        'before_values' => $adjustment->before_values,
                        'after_values' => $adjustment->after_values,
                        'created_at' => $adjustment->created_at?->format('M d, Y H:i'),
                    ])
                    ->all();
            }
        }

        return Inertia::render('Adjustments/Index', [
            'billings' => $billings,
            'status' => $status,
            'search' => $search,
            'selected' => $selected,
            'history' => $history,
        ]);
    }

    public function update(AdjustBillingRequest $request, Billing $billing): RedirectResponse
    {
        try {
            $this->adjustments->adjust(
                $request->user(),
                $billing,
                $request->adjustmentValues(),
                $request->validated()['reason'],
            );
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('adjustments.index', ['billing_id' => $billing->id, 'status' => $billing->status])
            ->with('success', 'Billing adjustment saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Billing $bill): array
    {
        $consumer = $bill->consumer;
        $calculation = $this->calculator->calculateStored($bill);

        return [
            'id' => $bill->id,
            'account_no' => $bill->account_no,
            'consumer_name' => $consumer?->name,
            'meter_id' => $consumer?->meter_id,
            'status' => $bill->status,
            'due_date' => $bill->due_date?->toDateString(),
            'prev_reading' => (float) $bill->prev_reading,
            'new_reading' => (float) $bill->new_reading,
            'consume' => (float) $bill->consume,
            'rate' => $calculation->rate,
            'sc_discount' => $calculation->scDiscount,
            'ft_discount' => $calculation->ftDiscount,
            'arrears' => $calculation->arrears,
            'installment_balance' => $calculation->installmentBalance,
            'extra_materials' => $calculation->extraMaterials,
            'penalty' => (float) $bill->penalty,
            'total_due' => $calculation->totalDue,
            'total_after_due' => $calculation->totalAfterDue,
        ];
    }
}
