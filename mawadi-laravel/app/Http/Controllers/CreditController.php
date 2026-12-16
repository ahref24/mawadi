<?php

namespace App\Http\Controllers;

use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Services\MaterialsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditController extends Controller
{
    public function __construct(private readonly MaterialsService $materials) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'open');
        $status = in_array($status, ['open', 'closed', 'all'], true) ? $status : 'open';
        $tag = trim((string) $request->query('tag', ''));
        $search = trim((string) $request->query('search', ''));
        $consumerId = (int) $request->query('consumer_id', 0);

        $credits = DeferredCredit::query()
            ->with('consumer')
            ->when($status === 'open', fn ($query) => $query->open())
            ->when($status === 'closed', fn ($query) => $query->where('exported', false))
            ->when($tag !== '', fn ($query) => $query->whereRaw('UPPER(credit_tag) = ?', [strtoupper($tag)]))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('account_no', 'like', "%{$search}%")
                        ->orWhereHas('consumer', fn ($consumer) => $consumer->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (DeferredCredit $row) => [
                'id' => $row->id,
                'account_no' => $row->account_no,
                'consumer_name' => $row->consumer?->name,
                'amount' => (float) $row->amount,
                'credit_tag' => $row->credit_tag,
                'items' => $row->items,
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
                ->map(fn (Consumer $consumer) => [
                    'id' => $consumer->id,
                    'account_no' => $consumer->account_no,
                    'name' => $consumer->name,
                    'meter_id' => $consumer->meter_id,
                    'reader_id' => $consumer->reader_id,
                ])
                ->all();
        }

        $consumer = $consumerId > 0 ? Consumer::query()->find($consumerId) : null;

        $tags = DeferredCredit::query()
            ->whereNotNull('credit_tag')
            ->where('credit_tag', '!=', '')
            ->selectRaw('credit_tag, COUNT(*) as total')
            ->groupBy('credit_tag')
            ->orderByDesc('total')
            ->limit(15)
            ->pluck('credit_tag')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        return Inertia::render('Credits/Index', [
            'credits' => $credits,
            'status' => $status,
            'tag' => $tag,
            'tags' => $tags,
            'search' => $search,
            'consumerOptions' => $options,
            'consumer' => $consumer !== null ? [
                'id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'name' => $consumer->name,
                'meter_id' => $consumer->meter_id,
                'reader_id' => $consumer->reader_id,
            ] : null,
            'summary' => [
                'open_count' => DeferredCredit::query()->open()->count(),
                'open_total' => round((float) DeferredCredit::query()->open()->sum('amount'), 2),
                'emat_open_total' => round((float) DeferredCredit::query()->open()
                    ->whereRaw('UPPER(credit_tag) = ?', ['EMAT'])->sum('amount'), 2),
                'reg_open_total' => round((float) DeferredCredit::query()->open()
                    ->whereRaw('UPPER(credit_tag) = ?', ['REG'])->sum('amount'), 2),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'credit_tag' => ['required', 'string', 'max:20'],
            'items' => ['nullable', 'string', 'max:50'],
            'billing_ref' => ['nullable', 'string', 'max:20'],
            'recorded_on' => ['nullable', 'date'],
        ]);

        $consumer = Consumer::query()->findOrFail($data['consumer_id']);

        DeferredCredit::create([
            'consumer_id' => $consumer->id,
            'account_no' => $consumer->account_no,
            'billing_ref' => $data['billing_ref'] ?? null,
            'amount' => round((float) $data['amount'], 2),
            'items' => $data['items'] ?? null,
            'credit_tag' => strtoupper(trim($data['credit_tag'])),
            'recorded_on' => $data['recorded_on'] ?? now()->toDateString(),
            'exported' => true,
        ]);

        return back()->with('success', 'Deferred credit recorded.');
    }

    public function update(Request $request, DeferredCredit $credit): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'credit_tag' => ['required', 'string', 'max:20'],
            'items' => ['nullable', 'string', 'max:50'],
            'billing_ref' => ['nullable', 'string', 'max:20'],
        ]);

        if (! $credit->exported) {
            return back()->with('error', 'Settled credits cannot be edited.');
        }

        $credit->update([
            'amount' => round((float) $data['amount'], 2),
            'credit_tag' => strtoupper(trim($data['credit_tag'])),
            'items' => $data['items'] ?? null,
            'billing_ref' => $data['billing_ref'] ?? null,
        ]);

        return back()->with('success', 'Deferred credit updated.');
    }

    public function destroy(DeferredCredit $credit): RedirectResponse
    {
        $this->materials->voidCredit($credit);

        return back()->with('success', 'Deferred credit voided.');
    }
}
