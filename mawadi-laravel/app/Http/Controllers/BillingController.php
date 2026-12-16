<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Http\Requests\GenerateBillsRequest;
use App\Models\Billing;
use App\Models\Consumer;
use App\Services\BillingCalculator;
use App\Services\BillingService;
use App\Services\InvoicePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    private const MAX_BATCH_INVOICES = 300;

    public function __construct(
        private readonly BillingCalculator $calculator,
        private readonly BillingService $billing,
        private readonly InvoicePdfService $invoices,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', Billing::STATUS_PENDING);
        $status = in_array($status, [Billing::STATUS_PENDING, Billing::STATUS_FOR_CASHIER], true)
            ? $status
            : Billing::STATUS_PENDING;
        $zone = trim((string) $request->query('zone', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Billing::query()
            ->with('consumer')
            ->where('status', $status)
            ->when($zone !== '', fn ($builder) => $builder->where(function ($nested) use ($zone) {
                $nested->where('zone', $zone)
                    ->orWhereHas('consumer', fn ($consumer) => $consumer->where('reader_id', $zone));
            }))
            ->when($search !== '', function ($builder) use ($search) {
                $builder->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('meter_id', 'like', "%{$search}%"));
                });
            })
            ->orderBy('new_reading_date')
            ->orderBy('zone')
            ->orderBy('account_no');

        $billings = $query->paginate(50)->withQueryString()->through(
            fn (Billing $billing) => $this->row($billing),
        );

        $forCashier = Billing::query()->where('status', Billing::STATUS_FOR_CASHIER);

        return Inertia::render('Billing/Index', [
            'billings' => $billings,
            'status' => $status,
            'zone' => $zone,
            'search' => $search,
            'zones' => $this->zones(),
            'summary' => [
                'pending' => Billing::query()->where('status', Billing::STATUS_PENDING)->count(),
                'for_cashier' => (clone $forCashier)->count(),
                'for_cashier_total' => round((float) (clone $forCashier)->get()->sum(
                    fn (Billing $billing) => $this->calculator->calculateStored($billing)->totalNow,
                ), 2),
                'past_due' => (clone $forCashier)->whereDate('due_date', '<', now()->toDateString())->count(),
            ],
        ]);
    }

    public function generate(GenerateBillsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $ids = $data['ids'] ?? [];

        $query = Billing::query()
            ->with('consumer')
            ->where('status', Billing::STATUS_PENDING)
            ->when($ids !== [], fn ($builder) => $builder->whereIn('id', $ids))
            ->when($ids === [] && filled($data['zone'] ?? null), fn ($builder) => $builder->where(function ($nested) use ($data) {
                $nested->where('zone', $data['zone'])
                    ->orWhereHas('consumer', fn ($consumer) => $consumer->where('reader_id', $data['zone']));
            }))
            ->when($ids === [] && filled($data['search'] ?? null), function ($builder) use ($data) {
                $search = $data['search'];
                $builder->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('meter_id', 'like', "%{$search}%"));
                });
            });

        $billings = $query->get();

        if ($billings->isEmpty()) {
            return back()->with('error', 'No captured readings matched the selection.');
        }

        $generated = 0;
        $errors = 0;

        foreach ($billings as $billing) {
            try {
                $this->billing->generate($billing, $request->user());
                $generated++;
            } catch (BillingRuleException) {
                $errors++;
            }
        }

        $message = "{$generated} bill(s) generated.";
        if ($errors > 0) {
            $message .= " {$errors} row(s) could not be generated.";
        }

        return redirect()
            ->route('billing.index', ['status' => Billing::STATUS_FOR_CASHIER])
            ->with($errors > 0 ? 'error' : 'success', $message);
    }

    public function invoice(Request $request, Billing $billing): HttpResponse
    {
        $billing->loadMissing('consumer');

        $pdf = $this->invoices->render([$billing], batch: false);
        $filename = 'invoice-'.($billing->account_no ?: $billing->id).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$filename.'"',
        ]);
    }

    public function batchInvoice(Request $request): HttpResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn (string $id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        $status = (string) $request->query('status', Billing::STATUS_FOR_CASHIER);
        $status = in_array($status, [Billing::STATUS_PENDING, Billing::STATUS_FOR_CASHIER, Billing::STATUS_PAID, Billing::STATUS_VOID], true)
            ? $status
            : Billing::STATUS_FOR_CASHIER;
        $zone = trim((string) $request->query('zone', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Billing::query()
            ->with('consumer')
            ->when($ids->isNotEmpty(), fn ($builder) => $builder->whereIn('id', $ids))
            ->when($ids->isEmpty(), fn ($builder) => $builder->where('status', $status))
            ->when($ids->isEmpty() && $zone !== '', fn ($builder) => $builder->where(function ($nested) use ($zone) {
                $nested->where('zone', $zone)
                    ->orWhereHas('consumer', fn ($consumer) => $consumer->where('reader_id', $zone));
            }))
            ->when($ids->isEmpty() && $search !== '', function ($builder) use ($search) {
                $builder->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('meter_id', 'like', "%{$search}%"));
                });
            })
            ->orderBy('zone')
            ->orderBy('account_no');

        $total = (clone $query)->count();

        abort_if($total === 0, 404, 'No bills matched the print selection.');

        if ($total > self::MAX_BATCH_INVOICES) {
            return response()->view('invoices.batch-limit', [
                'total' => $total,
                'maximum' => self::MAX_BATCH_INVOICES,
            ], 422);
        }

        $billings = $query->limit(self::MAX_BATCH_INVOICES)->get();

        $pdf = $this->invoices->render($billings, batch: true);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="billing-batch-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    private function zones(): array
    {
        $billingZones = Billing::query()
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct()
            ->pluck('zone');

        $consumerZones = Consumer::query()
            ->whereNotNull('reader_id')
            ->where('reader_id', '!=', '')
            ->distinct()
            ->pluck('reader_id');

        return $billingZones
            ->merge($consumerZones)
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn (string $value) => $value !== ''
                && strlen($value) <= 10
                && preg_match('/^[A-Za-z0-9 _-]+$/', $value) === 1)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Billing $billing): array
    {
        $consumer = $billing->consumer;
        $calculation = $this->calculator->calculateStored($billing);

        return [
            'id' => $billing->id,
            'account_no' => $billing->account_no,
            'zone' => $billing->zone ?: $consumer?->reader_id,
            'consumer_name' => $consumer?->name,
            'consumer_type' => $consumer?->consumer_type,
            'meter_id' => $consumer?->meter_id,
            'location' => $consumer?->location,
            'prev_reading_date' => $billing->prev_reading_date?->toDateString(),
            'new_reading_date' => $billing->new_reading_date?->toDateString(),
            'prev_reading' => (float) $billing->prev_reading,
            'new_reading' => (float) $billing->new_reading,
            'consume' => (float) $billing->consume,
            'rate' => $calculation->rate,
            'sc_discount' => $calculation->scDiscount,
            'ft_discount' => $calculation->ftDiscount,
            'arrears' => $calculation->arrears,
            'installment_balance' => $calculation->installmentBalance,
            'extra_materials' => $calculation->extraMaterials,
            'total_due' => $calculation->totalDue,
            'penalty' => $calculation->penalty,
            'total_after_due' => $calculation->totalAfterDue,
            'total_now' => $calculation->totalNow,
            'due_date' => $billing->due_date?->toDateString(),
            'is_past_due' => $billing->due_date !== null && $billing->due_date->lt(today()),
            'status' => $billing->status,
            'billed_by' => $billing->billed_by,
            'billed_at' => $billing->billed_at?->format('M d, Y H:i'),
        ];
    }
}
