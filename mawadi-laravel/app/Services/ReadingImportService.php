<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Imports\HeadingRows;
use App\Imports\NormalizesRowKeys;
use App\Models\Billing;
use App\Models\User;
use App\Support\ImportSummary;
use App\Support\LegacyDate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Captures readings from a CSV/XLSX file using the same accounting rules as
 * the manual reading workspace.
 */
class ReadingImportService
{
    use NormalizesRowKeys;

    public function __construct(
        private readonly ReadingService $readings,
        private readonly User $user,
    ) {}

    public function import(UploadedFile $file): ImportSummary
    {
        $summary = new ImportSummary;

        $sheets = Excel::toArray(new HeadingRows, $file);
        $rows = $sheets[0] ?? [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $row = $this->normalizeRowKeys($row);

            if ($this->isBlank($row)) {
                continue;
            }

            $account = $this->value($row, 'account_no', 'account', 'consumer_id');
            $reading = $this->value($row, 'reading', 'present_reading', 'new_reading');
            $readingDate = $this->value($row, 'reading_date', 'date', 'new_reading_date');

            if ($account === '') {
                $summary->error($rowNumber, 'Missing account number.');

                continue;
            }

            if (! is_numeric($reading)) {
                $summary->error($rowNumber, 'Reading must be numeric.');

                continue;
            }

            $parsedDate = LegacyDate::toDate($readingDate);
            if ($parsedDate === null) {
                $summary->error($rowNumber, 'Reading date is missing or invalid.');

                continue;
            }

            $openCycles = Billing::query()
                ->with('consumer')
                ->where('account_no', $account)
                ->where('status', Billing::STATUS_OPEN)
                ->get();

            if ($openCycles->isEmpty()) {
                $summary->error($rowNumber, "No open reading cycle was found for {$account}.");

                continue;
            }

            if ($openCycles->count() > 1) {
                $summary->skip();
                $summary->error($rowNumber, "{$account} has more than one open cycle.");

                continue;
            }

            $billing = $openCycles->first();
            if ($billing->consumer === null || ! $billing->consumer->is_active) {
                $summary->error($rowNumber, "{$account} is not an active consumer.");

                continue;
            }

            $dueDate = $this->value($row, 'due_date');
            $manualRate = $this->value($row, 'manual_rate', 'manual_amount');
            $parsedDueDate = $dueDate === '' ? null : LegacyDate::toDate($dueDate);

            if ($dueDate !== '' && $parsedDueDate === null) {
                $summary->error($rowNumber, 'Due date is invalid.');

                continue;
            }

            try {
                DB::transaction(fn () => $this->readings->capture($billing, [
                    'new_reading' => $reading,
                    'reading_date' => $parsedDate,
                    'due_date' => $parsedDueDate,
                    'manual_rate' => $manualRate === '' ? null : $manualRate,
                ], $this->user));
            } catch (BillingRuleException $exception) {
                $summary->error($rowNumber, $exception->getMessage());

                continue;
            }

            $summary->imported++;
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function value(array $row, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }
}
