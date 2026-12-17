<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Http\Requests\CaptureReadingRequest;
use App\Models\Billing;
use App\Models\Consumer;
use App\Services\BillingCalculator;
use App\Services\ReadingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReadingController extends Controller
{
    public function __construct(
        private readonly ReadingService $readings,
        private readonly BillingCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', Billing::STATUS_OPEN);
        $status = in_array($status, [Billing::STATUS_OPEN, Billing::STATUS_PENDING], true)
            ? $status
            : Billing::STATUS_OPEN;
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
            ->orderBy('zone')
            ->orderBy('account_no');

        $billings = $query->paginate(50)->withQueryString()->through(
            fn (Billing $billing) => $this->row($billing),
        );

        $duplicateCycles = Billing::query()
            ->select('consumer_id')
            ->where('status', Billing::STATUS_OPEN)
            ->whereNotNull('consumer_id')
            ->groupBy('consumer_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        return Inertia::render('Readings/Index', [
            'billings' => $billings,
            'status' => $status,
            'zone' => $zone,
            'search' => $search,
            'zones' => $this->zones(),
            'summary' => [
                'open' => Billing::query()->where('status', Billing::STATUS_OPEN)->count(),
                'captured' => Billing::query()->where('status', Billing::STATUS_PENDING)->count(),
                'duplicate_consumers' => $duplicateCycles,
            ],
        ]);
    }

    public function store(CaptureReadingRequest $request, Billing $billing): RedirectResponse
    {
        try {
            $this->readings->capture($billing, $request->validated(), $request->user());
        } catch (BillingRuleException $exception) {
            throw ValidationException::withMessages([
                'new_reading' => $exception->getMessage(),
            ]);
        }

        return back()->with('success', "Reading for {$billing->account_no} captured.");
    }

    /**
     * Save every reading that has a present reading entered on the page.
     * Rows without an entered present reading are never sent by the client;
     * each submitted row is captured independently so one invalid reading
     * (lower than previous, duplicate open cycle, ...) does not block the rest.
     */
    public function storeEntered(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'readings' => ['required', 'array', 'min:1'],
            'readings.*.billing_id' => ['required', 'integer', 'exists:billings,id'],
            'readings.*.new_reading' => ['required', 'numeric', 'min:0', 'max:999999'],
            'readings.*.reading_date' => ['required', 'date'],
            'readings.*.due_date' => ['nullable', 'date'],
            'readings.*.manual_rate' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        $items = collect($data['readings'])
            ->filter(fn (array $item) => trim((string) ($item['new_reading'] ?? '')) !== '')
            ->unique(fn (array $item) => (int) $item['billing_id'])
            ->values();

        if ($items->isEmpty()) {
            return back()->with('error', 'No present readings were entered. Type a present reading first, then save.');
        }

        $saved = 0;
        $failures = [];

        foreach ($items as $item) {
            $billing = Billing::query()->with('consumer')->findOrFail($item['billing_id']);
            $label = $billing->account_no ?: ('#'.$billing->id);

            try {
                $this->readings->capture($billing, [
                    'new_reading' => $item['new_reading'],
                    'reading_date' => $item['reading_date'],
                    'due_date' => $item['due_date'] ?? null,
                    'manual_rate' => $item['manual_rate'] ?? null,
                ], $request->user());

                $saved++;
            } catch (BillingRuleException $exception) {
                $failures[] = "{$label}: {$exception->getMessage()}";
            }
        }

        $savedText = "Saved {$saved} reading(s).";

        if ($failures !== []) {
            return back()->with('error', $savedText.' Not saved — '.implode(' ', $failures));
        }

        return back()->with('success', $savedText);
    }

    public function preview(CaptureReadingRequest $request, Billing $billing): JsonResponse
    {
        if ($billing->status !== Billing::STATUS_OPEN || $billing->consumer === null) {
            return response()->json(['message' => 'This cycle cannot be read.'], 422);
        }

        $data = $request->validated();
        $previous = (float) ($billing->prev_reading ?? 0);
        $present = (float) $data['new_reading'];
        $consume = $previous <= 0 ? $present : max(0, $present - $previous);
        $readingDate = CarbonImmutable::parse($data['reading_date']);
        $dueDate = filled($data['due_date'] ?? null)
            ? CarbonImmutable::parse($data['due_date'])
            : $readingDate->addDays(10);

        try {
            $calculation = $this->calculator->calculateReading(
                consumer: $billing->consumer,
                consume: $consume,
                manualRate: filled($data['manual_rate'] ?? null) ? (float) $data['manual_rate'] : null,
                arrears: (float) $billing->arrears,
                installmentBalance: (float) $billing->installment_balance,
                extraMaterials: (float) $billing->extra_materials,
                dueDate: $dueDate,
                newRegister: strtoupper((string) $billing->new_register) === 'Y',
                startDay: $billing->start_day,
            );
        } catch (BillingRuleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($calculation->toArray());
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
            'has_senior_discount' => (bool) $consumer?->has_senior_discount,
            'has_franchise_discount' => (bool) $consumer?->has_franchise_discount,
            'new_register' => $billing->new_register,
            'start_day' => $billing->start_day,
            'prev_reading_date' => $billing->prev_reading_date?->toDateString(),
            'prev_reading' => $billing->prev_reading === null ? null : (float) $billing->prev_reading,
            'new_reading_date' => $billing->new_reading_date?->toDateString(),
            'new_reading' => $billing->new_reading === null ? null : (float) $billing->new_reading,
            'consume' => $billing->consume === null ? null : (float) $billing->consume,
            'due_date' => $billing->due_date?->toDateString(),
            'arrears' => (float) $billing->arrears,
            'installment_balance' => (float) $billing->installment_balance,
            'extra_materials' => (float) $billing->extra_materials,
            'status' => $billing->status,
            'carried_balance' => round((float) $billing->arrears + (float) $billing->installment_balance + (float) $billing->extra_materials, 2),
            'total_due' => $billing->status === Billing::STATUS_PENDING ? $calculation->totalDue : null,
            'total_after_due' => $billing->status === Billing::STATUS_PENDING ? $calculation->totalAfterDue : null,
            'reading_entered_by' => $billing->reading_entered_by,
            'reading_entered_at' => $billing->reading_entered_at?->format('M d, Y H:i'),
        ];
    }
}
