<?php

namespace App\Services;

use App\Imports\HeadingRows;
use App\Imports\NormalizesRowKeys;
use App\Models\Tariff;
use App\Support\ImportSummary;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class TariffImportService
{
    use NormalizesRowKeys;

    /**
     * Expected headers: consume, rate, bracket (optional), is_shown (optional).
     */
    public function import(UploadedFile $file, string $type): ImportSummary
    {
        $summary = new ImportSummary;

        $sheets = Excel::toArray(new HeadingRows, $file);
        $rows = $sheets[0] ?? [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $row = $this->normalizeRowKeys($row);

            $consume = trim((string) ($row['consume'] ?? $row['cubic_meter'] ?? ''));
            $rate = trim((string) ($row['rate'] ?? $row['amount'] ?? ''));

            if ($consume === '' && $rate === '') {
                continue;
            }

            if (! is_numeric($consume) || (int) $consume < 1) {
                $summary->error($rowNumber, 'Consume must be a positive whole number.');

                continue;
            }

            if (! is_numeric(str_replace(',', '', $rate))) {
                $summary->error($rowNumber, 'Rate must be numeric.');

                continue;
            }

            $tariff = Tariff::query()->firstOrNew([
                'type' => $type,
                'consume' => (int) $consume,
            ]);

            $existed = $tariff->exists;

            $tariff->fill([
                'bracket' => is_numeric($row['bracket'] ?? null) ? (int) $row['bracket'] : null,
                'rate' => (float) str_replace(',', '', $rate),
                'is_shown' => $this->boolean((string) ($row['is_shown'] ?? $row['rshow'] ?? ''), true),
            ])->save();

            $existed ? $summary->updated++ : $summary->imported++;
        }

        return $summary;
    }

    private function boolean(string $value, bool $default): bool
    {
        if ($value === '') {
            return $default;
        }

        return in_array(strtolower($value), ['y', 'yes', '1', 'true', 'on'], true);
    }
}
