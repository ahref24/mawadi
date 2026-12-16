<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportRequest;
use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Import;
use App\Models\Tariff;
use App\Services\ConsumerImportService;
use App\Services\ReadingImportService;
use App\Services\ReadingService;
use App\Services\TariffImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Imports/Index', [
            'imports' => Import::query()
                ->with('user:id,name,username')
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (Import $import) => [
                    'id' => $import->id,
                    'type' => $import->type,
                    'type_label' => $import->typeLabel(),
                    'filename' => $import->filename,
                    'user' => $import->user?->name ?: $import->user?->username,
                    'imported' => $import->imported,
                    'updated' => $import->updated,
                    'skipped' => $import->skipped,
                    'error_count' => count($import->errors ?? []),
                    'created_at' => $import->created_at?->format('M d, Y H:i'),
                ]),
            'counts' => [
                'consumers' => Consumer::count(),
                'residential_tariffs' => Tariff::query()->forType(Tariff::TYPE_RESIDENTIAL)->count(),
                'commercial_tariffs' => Tariff::query()->forType(Tariff::TYPE_COMMERCIAL)->count(),
                'open_readings' => Billing::query()->where('status', Billing::STATUS_OPEN)->count(),
            ],
        ]);
    }

    public function store(ImportRequest $request): RedirectResponse
    {
        $type = $request->string('type')->toString();
        $file = $request->file('file');

        try {
            $summary = DB::transaction(function () use ($request, $type, $file) {
                $summary = match ($type) {
                    Import::TYPE_CONSUMERS => (new ConsumerImportService($request->boolean('update_existing')))->import($file),
                    Import::TYPE_READINGS => (new ReadingImportService(
                        app(ReadingService::class),
                        $request->user(),
                    ))->import($file),
                    default => (new TariffImportService)->import(
                        $file,
                        $request->string('tariff_type', Tariff::TYPE_RESIDENTIAL)->toString(),
                    ),
                };

                Import::query()->create([
                    'type' => $type,
                    'filename' => $file->getClientOriginalName(),
                    'user_id' => $request->user()->id,
                    'imported' => $summary->imported,
                    'updated' => $summary->updated,
                    'skipped' => $summary->skipped,
                    'errors' => $summary->errors,
                ]);

                return $summary;
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Import failed. Check the file format and try again.');
        }

        return redirect()
            ->route('imports.index')
            ->with('success', 'Import finished: '.$summary->imported.' created, '.$summary->updated.' updated, '.$summary->skipped.' skipped.')
            ->with('import_summary', $summary->toArray());
    }

    public function template(string $type): StreamedResponse
    {
        abort_unless(in_array($type, [Import::TYPE_CONSUMERS, Import::TYPE_TARIFFS, Import::TYPE_READINGS], true), 404);

        $headers = match ($type) {
            Import::TYPE_CONSUMERS => ['account_no', 'name', 'consumer_type', 'location', 'contacts', 'reader_id', 'meter_id', 'is_registered', 'has_senior_discount', 'has_franchise_discount', 'payment_mode', 'is_active'],
            Import::TYPE_READINGS => ['account_no', 'reading_date', 'reading', 'due_date', 'manual_rate'],
            default => ['consume', 'rate', 'bracket', 'is_shown'],
        };

        $sample = match ($type) {
            Import::TYPE_CONSUMERS => ['011-12-999', 'DELA CRUZ, Juan', 'Residential', 'Brgy. Sinagtala', '09171234567', 'ZONE1', 'MTR-0001', 'Y', 'N', 'N', '', 'Y'],
            Import::TYPE_READINGS => ['011-12-999', '2026-12-15', '123', '', ''],
            default => ['1', '170.00', '1', 'Y'],
        };

        return response()->streamDownload(function () use ($headers, $sample) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            fputcsv($handle, $sample);
            fclose($handle);
        }, "mawadi-{$type}-template.csv", ['Content-Type' => 'text/csv']);
    }
}
