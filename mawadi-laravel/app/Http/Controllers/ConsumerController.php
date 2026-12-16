<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsumerRequest;
use App\Models\Consumer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConsumerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'zone' => (string) $request->query('zone', ''),
            'type' => (string) $request->query('type', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $consumers = Consumer::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $term = '%'.$filters['search'].'%';

                $query->where(function ($query) use ($term) {
                    $query->where('account_no', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('meter_id', 'like', $term);
                });
            })
            ->when($filters['zone'] !== '', fn ($query) => $query->where('reader_id', $filters['zone']))
            ->when($filters['type'] !== '', fn ($query) => $query->where('consumer_type', $filters['type']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->orderBy('account_no')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Consumer $consumer) => [
                'id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'name' => $consumer->name,
                'consumer_type' => $consumer->consumer_type,
                'location' => $consumer->location,
                'reader_id' => $consumer->reader_id,
                'meter_id' => $consumer->meter_id,
                'has_senior_discount' => $consumer->has_senior_discount,
                'has_franchise_discount' => $consumer->has_franchise_discount,
                'is_registered' => $consumer->is_registered,
                'is_active' => $consumer->is_active,
            ]);

        return Inertia::render('Consumers/Index', [
            'consumers' => $consumers,
            'filters' => $filters,
            'zones' => Consumer::query()
                ->whereNotNull('reader_id')
                ->distinct()
                ->orderBy('reader_id')
                ->pluck('reader_id'),
            'types' => [Consumer::TYPE_RESIDENTIAL, Consumer::TYPE_COMMERCIAL, Consumer::TYPE_GOVERNMENT],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Consumers/Form', [
            'consumer' => null,
            'zones' => $this->zones(),
            'types' => [Consumer::TYPE_RESIDENTIAL, Consumer::TYPE_COMMERCIAL, Consumer::TYPE_GOVERNMENT],
        ]);
    }

    public function store(ConsumerRequest $request): RedirectResponse
    {
        $consumer = Consumer::query()->create($request->validated());

        return redirect()
            ->route('consumers.show', $consumer)
            ->with('success', "Consumer {$consumer->account_no} created.");
    }

    public function show(Consumer $consumer): Response
    {
        $consumer->load([
            'billings' => fn ($query) => $query->orderByDesc('id')->limit(8),
            'payments' => fn ($query) => $query->orderByDesc('paid_at')->orderByDesc('id')->limit(8),
        ]);

        return Inertia::render('Consumers/Show', [
            'consumer' => [
                'id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'name' => $consumer->name,
                'consumer_type' => $consumer->consumer_type,
                'location' => $consumer->location,
                'contacts' => $consumer->contacts,
                'reader_id' => $consumer->reader_id,
                'meter_id' => $consumer->meter_id,
                'payment_mode' => $consumer->payment_mode,
                'is_registered' => $consumer->is_registered,
                'has_senior_discount' => $consumer->has_senior_discount,
                'has_franchise_discount' => $consumer->has_franchise_discount,
                'is_active' => $consumer->is_active,
                'created_at' => $consumer->created_at?->format('M d, Y'),
            ],
            'stats' => [
                'billed' => (float) $consumer->billings()->sum('rate'),
                'paid' => (float) $consumer->payments()->sum('amount'),
                'receivables' => (float) $consumer->receivables()->sum('amount'),
                'credits' => (float) $consumer->deferredCredits()->sum('amount'),
                'billing_count' => $consumer->billings()->count(),
                'payment_count' => $consumer->payments()->count(),
            ],
            'billings' => $consumer->billings->map(fn ($billing) => [
                'id' => $billing->id,
                'reading_date' => $billing->new_reading_date?->format('M d, Y'),
                'consume' => (float) $billing->consume,
                'rate' => (float) $billing->rate,
                'penalty' => (float) $billing->penalty,
                'status' => $billing->status,
                'due_date' => $billing->due_date?->format('M d, Y'),
                'is_paid' => $billing->isPaid(),
            ]),
            'payments' => $consumer->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'paid_at' => $payment->paid_at?->format('M d, Y H:i'),
                'amount' => (float) $payment->amount,
                'billing_id' => $payment->billing_id,
                'collected_by' => $payment->collected_by,
            ]),
        ]);
    }

    public function edit(Consumer $consumer): Response
    {
        return Inertia::render('Consumers/Form', [
            'consumer' => [
                'id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'name' => $consumer->name,
                'consumer_type' => $consumer->consumer_type,
                'location' => $consumer->location,
                'contacts' => $consumer->contacts,
                'reader_id' => $consumer->reader_id,
                'meter_id' => $consumer->meter_id,
                'payment_mode' => $consumer->payment_mode,
                'is_registered' => $consumer->is_registered,
                'has_senior_discount' => $consumer->has_senior_discount,
                'has_franchise_discount' => $consumer->has_franchise_discount,
                'is_active' => $consumer->is_active,
            ],
            'zones' => $this->zones(),
            'types' => [Consumer::TYPE_RESIDENTIAL, Consumer::TYPE_COMMERCIAL, Consumer::TYPE_GOVERNMENT],
        ]);
    }

    public function update(ConsumerRequest $request, Consumer $consumer): RedirectResponse
    {
        $consumer->update($request->validated());

        return redirect()
            ->route('consumers.show', $consumer)
            ->with('success', "Consumer {$consumer->account_no} updated.");
    }

    public function toggle(Consumer $consumer): RedirectResponse
    {
        $consumer->update(['is_active' => ! $consumer->is_active]);

        return back()->with(
            'success',
            "Consumer {$consumer->account_no} ".($consumer->is_active ? 'activated' : 'deactivated').'.',
        );
    }

    /**
     * @return array<int, string>
     */
    private function zones(): array
    {
        return Consumer::query()
            ->whereNotNull('reader_id')
            ->distinct()
            ->orderBy('reader_id')
            ->pluck('reader_id')
            ->all();
    }
}
