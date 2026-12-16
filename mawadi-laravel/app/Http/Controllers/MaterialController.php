<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingRuleException;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\ExtraMaterialCounter;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Services\MaterialsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialController extends Controller
{
    public function __construct(private readonly MaterialsService $materials) {}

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

        $counters = ExtraMaterialCounter::query()
            ->where('is_shown', true)
            ->where('count', '<', 3)
            ->get()
            ->keyBy('consumer_id');

        return Inertia::render('Materials/Index', [
            'materials' => Material::query()
                ->orderBy('name')
                ->get()
                ->map(fn (Material $material) => [
                    'id' => $material->id,
                    'code' => $material->code,
                    'name' => $material->name,
                    'amount' => (float) $material->amount,
                    'is_shown' => (bool) $material->is_shown,
                ])
                ->all(),
            'stockBalances' => MaterialStock::query()
                ->where('exported', true)
                ->selectRaw('material_name, SUM(quantity) as quantity')
                ->groupBy('material_name')
                ->orderBy('material_name')
                ->get()
                ->map(fn (MaterialStock $stock) => [
                    'material_name' => $stock->material_name,
                    'quantity' => (float) $stock->quantity,
                ])
                ->all(),
            'stockEntries' => MaterialStock::query()
                ->orderByDesc('id')
                ->limit(30)
                ->get(['id', 'material_name', 'quantity', 'recorded_on', 'exported'])
                ->map(fn (MaterialStock $stock) => [
                    'id' => $stock->id,
                    'material_name' => $stock->material_name,
                    'quantity' => (float) $stock->quantity,
                    'recorded_on' => $stock->recorded_on?->toDateString(),
                    'exported' => (bool) $stock->exported,
                ])
                ->all(),
            'ematCredits' => DeferredCredit::query()
                ->with('consumer')
                ->whereRaw('UPPER(credit_tag) = ?', ['EMAT'])
                ->open()
                ->orderBy('id')
                ->get()
                ->map(function (DeferredCredit $credit) use ($counters) {
                    $counter = $credit->consumer_id !== null
                        ? $counters->get($credit->consumer_id)
                        : null;

                    return [
                        'id' => $credit->id,
                        'consumer_id' => $credit->consumer_id,
                        'account_no' => $credit->account_no,
                        'consumer_name' => $credit->consumer?->name,
                        'amount' => (float) $credit->amount,
                        'items' => $credit->items,
                        'recorded_on' => $credit->recorded_on?->toDateString(),
                        'installment_amount' => $counter !== null ? (float) $counter->amount : null,
                        'installment_count' => $counter?->count,
                    ];
                })
                ->all(),
            'search' => $search,
            'consumerOptions' => $options,
            'consumer' => $consumer !== null ? [
                'id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'name' => $consumer->name,
                'meter_id' => $consumer->meter_id,
                'reader_id' => $consumer->reader_id,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0'],
            'is_shown' => ['nullable', 'boolean'],
        ]);

        Material::create([
            'code' => $data['code'] ?? null,
            'name' => trim($data['name']),
            'amount' => round((float) $data['amount'], 2),
            'is_shown' => $request->boolean('is_shown'),
        ]);

        return back()->with('success', 'Material added.');
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0'],
            'is_shown' => ['nullable', 'boolean'],
        ]);

        $material->update([
            'code' => $data['code'] ?? null,
            'name' => trim($data['name']),
            'amount' => round((float) $data['amount'], 2),
            'is_shown' => $request->boolean('is_shown'),
        ]);

        return back()->with('success', 'Material updated.');
    }

    public function destroy(Material $material): RedirectResponse
    {
        $material->update(['is_shown' => false]);

        return back()->with('success', 'Material hidden from the catalog.');
    }

    public function storeStock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'material_name' => ['required', 'string', 'max:50'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'recorded_on' => ['nullable', 'date'],
        ]);

        MaterialStock::create([
            'material_name' => trim($data['material_name']),
            'quantity' => round((float) $data['quantity'], 2),
            'recorded_on' => $data['recorded_on'] ?? now()->toDateString(),
            'exported' => true,
        ]);

        return back()->with('success', 'Stock entry recorded.');
    }

    public function voidStock(MaterialStock $stock): RedirectResponse
    {
        $stock->update(['exported' => false]);

        return back()->with('success', 'Stock entry voided.');
    }

    public function chargeExtra(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'amount' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $consumer = Consumer::query()->findOrFail($data['consumer_id']);
        $material = Material::query()->findOrFail($data['material_id']);
        $amount = isset($data['amount']) && (float) $data['amount'] > 0
            ? (float) $data['amount']
            : (float) $material->amount;

        try {
            $this->materials->chargeExtraMaterials($request->user(), $consumer, $material, $amount);
        } catch (BillingRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Extra materials charged to {$consumer->account_no}.");
    }

    public function voidEmat(DeferredCredit $credit): RedirectResponse
    {
        if (strtoupper((string) $credit->credit_tag) !== 'EMAT') {
            return back()->with('error', 'This credit is not an extra-materials charge.');
        }

        $this->materials->voidCredit($credit);

        return back()->with('success', 'Extra-materials charge voided.');
    }
}
