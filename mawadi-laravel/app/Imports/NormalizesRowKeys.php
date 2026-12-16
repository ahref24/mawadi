<?php

namespace App\Imports;

trait NormalizesRowKeys
{
    /**
     * Strip UTF-8 BOMs and stray whitespace from heading keys so Excel-exported
     * CSVs map to the same columns as clean templates.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function normalizeRowKeys(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $key = str_replace("\xEF\xBB\xBF", '', (string) $key);
            $normalized[trim($key)] = $value;
        }

        return $normalized;
    }
}
