<?php

namespace App\Support;

class ImportSummary
{
    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        public int $imported = 0,
        public int $updated = 0,
        public int $skipped = 0,
    ) {}

    public function error(int $row, string $message): void
    {
        $this->errors[] = "Row {$row}: {$message}";
    }

    public function skip(): void
    {
        $this->skipped++;
    }

    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'errors' => array_slice($this->errors, 0, 100),
            'error_count' => count($this->errors),
        ];
    }
}
