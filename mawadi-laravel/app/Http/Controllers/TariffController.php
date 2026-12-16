<?php

namespace App\Http\Controllers;

use App\Http\Requests\TariffRequest;
use App\Models\Tariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TariffController extends Controller
{
    private const TYPES = [Tariff::TYPE_RESIDENTIAL, Tariff::TYPE_COMMERCIAL];

    public function index(Request $request): Response
    {
        $type = (string) $request->query('type', Tariff::TYPE_RESIDENTIAL);
        $type = in_array($type, self::TYPES, true) ? $type : Tariff::TYPE_RESIDENTIAL;
        $search = trim((string) $request->query('search', ''));

        $tariffs = Tariff::query()
            ->forType($type)
            ->when($search !== '', fn ($query) => $query->where('consume', 'like', '%'.$search.'%'))
            ->orderBy('consume')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Tariff $tariff) => [
                'id' => $tariff->id,
                'consume' => $tariff->consume,
                'bracket' => $tariff->bracket,
                'rate' => (float) $tariff->rate,
                'is_shown' => $tariff->is_shown,
            ]);

        $base = Tariff::query()->forType($type);

        return Inertia::render('Tariffs/Index', [
            'tariffs' => $tariffs,
            'type' => $type,
            'types' => self::TYPES,
            'search' => $search,
            'summary' => [
                'count' => (clone $base)->count(),
                'min' => (clone $base)->min('consume'),
                'max' => (clone $base)->max('consume'),
                'average_rate' => round((float) (clone $base)->avg('rate'), 2),
            ],
        ]);
    }

    public function store(TariffRequest $request): RedirectResponse
    {
        $tariff = Tariff::query()->create($request->validated());

        return redirect()
            ->route('tariffs.index', ['type' => $tariff->type])
            ->with('success', "Tariff for {$tariff->consume} m³ added.");
    }

    public function update(TariffRequest $request, Tariff $tariff): RedirectResponse
    {
        $tariff->update([
            'rate' => $request->float('rate'),
            'bracket' => $request->filled('bracket') ? $request->integer('bracket') : null,
            'is_shown' => $request->boolean('is_shown'),
        ]);

        return back()->with('success', "Tariff for {$tariff->consume} m³ updated.");
    }

    public function destroy(Tariff $tariff): RedirectResponse
    {
        $type = $tariff->type;
        $consume = $tariff->consume;
        $tariff->delete();

        return redirect()
            ->route('tariffs.index', ['type' => $type])
            ->with('success', "Tariff for {$consume} m³ removed.");
    }
}
