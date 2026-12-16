<?php

namespace App\Http\Controllers;

use App\Models\Consumer;
use App\Models\Receivable;
use App\Models\RegistrationFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReceivableController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'open');
        $status = in_array($status, ['open', 'closed', 'all'], true) ? $status : 'open';
        $search = trim((string) $request->query('search', ''));
        $consumerId = (int) $request->query('consumer_id', 0);

        $receivables = Receivable::query()
            ->with('consumer')
            ->when($status === 'open', fn ($query) => $query->open())
            ->when($status === 'closed', fn ($query) => $query->where('exported', false))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Receivable $row) => [
                'id' => $row->id,
                'account_no' => $row->account_no,
                'consumer_name' => $row->consumer?->name,
                'amount' => (float) $row->amount,
                'billing_ref' => $row->billing_ref,
                'recorded_on' => $row->recorded_on?->toDateString(),
                'is_open' => (bool) $row->exported && (float) $row->amount > 0,
            ]);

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
                ->get(['id', 'account_no', 'name', 'meter_id', 'reader_id'])
                ->map(fn (Consumer $consumer) => $this->consumerRow($consumer))
                ->all();
        }

        $consumer = $consumerId > 0 ? Consumer::query()->find($consumerId) : null;

        return Inertia::render('Receivables/Index', [
            'receivables' => $receivables,
            'status' => $status,
            'search' => $search,
            'consumerOptions' => $options,
            'consumer' => $consumer !== null ? $this->consumerRow($consumer) : null,
            'registrationFees' => RegistrationFee::query()
                ->orderByDesc('recorded_on')
                ->orderByDesc('id')
                ->get()
                ->map(fn (RegistrationFee $fee) => [
                    'id' => $fee->id,
                    'name' => $fee->name,
                    'amount' => (float) $fee->amount,
                    'recorded_on' => $fee->recorded_on?->toDateString(),
                    'is_active' => (bool) $fee->is_active,
                ])
                ->all(),
            'summary' => [
                'open_count' => Receivable::query()->open()->count(),
                'open_total' => round((float) Receivable::query()->open()->sum('amount'), 2),
                'closed_count' => Receivable::query()->where('exported', false)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'billing_ref' => ['nullable', 'string', 'max:20'],
            'recorded_on' => ['nullable', 'date'],
        ]);

        $consumer = Consumer::query()->findOrFail($data['consumer_id']);

        Receivable::create([
            'consumer_id' => $consumer->id,
            'account_no' => $consumer->account_no,
            'billing_ref' => $data['billing_ref'] ?? null,
            'amount' => round((float) $data['amount'], 2),
            'recorded_on' => $data['recorded_on'] ?? now()->toDateString(),
            'exported' => true,
        ]);

        return back()->with('success', 'Receivable recorded.');
    }

    public function update(Request $request, Receivable $receivable): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'billing_ref' => ['nullable', 'string', 'max:20'],
        ]);

        if (! $receivable->exported) {
            return back()->with('error', 'Settled receivables cannot be edited.');
        }

        $receivable->update([
            'amount' => round((float) $data['amount'], 2),
            'billing_ref' => $data['billing_ref'] ?? null,
        ]);

        return back()->with('success', 'Receivable updated.');
    }

    public function destroy(Receivable $receivable): RedirectResponse
    {
        $receivable->update(['exported' => false]);

        return back()->with('success', 'Receivable voided.');
    }

    public function storeFee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0'],
            'recorded_on' => ['nullable', 'date'],
        ]);

        RegistrationFee::create([
            'name' => $data['name'] ?? null,
            'amount' => round((float) $data['amount'], 2),
            'recorded_on' => $data['recorded_on'] ?? now()->toDateString(),
            'is_active' => true,
        ]);

        return back()->with('success', 'Registration fee added.');
    }

    public function updateFee(Request $request, RegistrationFee $fee): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $fee->update([
            'name' => $data['name'] ?? null,
            'amount' => round((float) $data['amount'], 2),
        ]);

        return back()->with('success', 'Registration fee updated.');
    }

    public function toggleFee(RegistrationFee $fee): RedirectResponse
    {
        $fee->update(['is_active' => ! $fee->is_active]);

        return back()->with('success', 'Registration fee updated.');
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
        ];
    }
}
