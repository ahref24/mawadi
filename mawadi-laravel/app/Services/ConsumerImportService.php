<?php

namespace App\Services;

use App\Imports\HeadingRows;
use App\Imports\NormalizesRowKeys;
use App\Models\Consumer;
use App\Support\ImportSummary;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class ConsumerImportService
{
    use NormalizesRowKeys;

    public function __construct(private readonly bool $updateExisting = false) {}

    /**
     * Expected headers (case/spacing insensitive):
     * account_no, name, consumer_type, location, contacts, reader_id,
     * meter_id, is_registered, has_senior_discount,
     * has_franchise_discount, payment_mode, is_active.
     */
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
            $name = $this->value($row, 'name', 'consumer_name');

            if ($account === '') {
                $summary->error($rowNumber, 'Missing account number.');

                continue;
            }

            if ($name === '') {
                $summary->error($rowNumber, 'Missing consumer name.');

                continue;
            }

            if (mb_strlen($account) > 50 || mb_strlen($name) > 120) {
                $summary->error($rowNumber, 'Account number or name exceeds the allowed length.');

                continue;
            }

            $type = $this->consumerType($this->value($row, 'consumer_type', 'type'));

            if ($type === null) {
                $summary->error($rowNumber, 'Unknown consumer type. Use Residential, Commercial or Government.');

                continue;
            }

            $existing = Consumer::query()->where('account_no', $account)->first();

            if ($existing !== null && ! $this->updateExisting) {
                $summary->skip();

                continue;
            }

            $attributes = [
                'consumer_type' => $type,
                'name' => $name,
            ];

            $stringFields = [
                'location' => ['location', 'consumer_location'],
                'contacts' => ['contacts', 'consumer_contacts'],
                'reader_id' => ['reader_id', 'zone', 'consumer_reader_id'],
                'meter_id' => ['meter_id'],
                'payment_mode' => ['payment_mode'],
            ];

            foreach ($stringFields as $field => $keys) {
                if ($existing === null || $this->hasAnyColumn($row, ...$keys)) {
                    $attributes[$field] = $this->nullableValue($row, ...$keys);
                }
            }

            $booleanFields = [
                'is_registered' => ['is_registered'],
                'has_senior_discount' => ['has_senior_discount', 'senior_discount', 'isdisc'],
                'has_franchise_discount' => ['has_franchise_discount', 'franchise_discount', 'isdiscountfranchise'],
                'is_active' => ['is_active', 'active'],
            ];

            foreach ($booleanFields as $field => $keys) {
                if ($existing === null) {
                    $attributes[$field] = $this->boolean(
                        $this->value($row, ...$keys),
                        in_array($field, ['is_registered', 'is_active'], true),
                    );
                } elseif ($this->hasAnyColumn($row, ...$keys)) {
                    $attributes[$field] = $this->boolean($this->value($row, ...$keys));
                }
            }

            if ($existing !== null) {
                $existing->update($attributes);
                $summary->updated++;

                continue;
            }

            Consumer::query()->create(['account_no' => $account, ...$attributes]);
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

    /**
     * @param  array<string, mixed>  $row
     */
    private function nullableValue(array $row, string ...$keys): ?string
    {
        $value = $this->value($row, ...$keys);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hasAnyColumn(array $row, string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return true;
            }
        }

        return false;
    }

    private function consumerType(string $value): ?string
    {
        return match (strtolower($value)) {
            '', '1', 'residential', 'res' => Consumer::TYPE_RESIDENTIAL,
            '2', 'commercial', 'com' => Consumer::TYPE_COMMERCIAL,
            '3', 'government', 'gov' => Consumer::TYPE_GOVERNMENT,
            default => null,
        };
    }

    private function boolean(string $value, bool $default = false): bool
    {
        if ($value === '') {
            return $default;
        }

        return in_array(strtolower($value), ['y', 'yes', '1', 'true', 'on'], true);
    }
}
