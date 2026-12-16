<?php

namespace App\Console\Commands;

use App\Models\Billing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReadingsAudit extends Command
{
    protected $signature = 'mawadi:readings-audit
                            {--limit=25 : Number of rows to print per section}';

    protected $description = 'Report duplicate or incomplete open reading cycles without modifying data';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $duplicates = Billing::query()
            ->select('consumer_id', DB::raw('COUNT(*) as cycles'))
            ->where('status', Billing::STATUS_OPEN)
            ->whereNotNull('consumer_id')
            ->groupBy('consumer_id')
            ->havingRaw('COUNT(*) > 1')
            ->with('consumer:id,account_no,name')
            ->limit($limit)
            ->get();

        $duplicateTotal = Billing::query()
            ->select('consumer_id')
            ->where('status', Billing::STATUS_OPEN)
            ->whereNotNull('consumer_id')
            ->groupBy('consumer_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        $withoutPrevious = Billing::query()
            ->where('status', Billing::STATUS_OPEN)
            ->whereNull('prev_reading')
            ->count();

        $inactiveConsumers = Billing::query()
            ->where('status', Billing::STATUS_OPEN)
            ->whereHas('consumer', fn ($query) => $query->where('is_active', false))
            ->count();

        $orphaned = Billing::query()
            ->where('status', Billing::STATUS_OPEN)
            ->whereNull('consumer_id')
            ->count();

        $this->info("Duplicate open-cycle consumers: {$duplicateTotal}");
        foreach ($duplicates as $row) {
            $this->line(" - Consumer {$row->consumer_id}: {$row->consumer?->account_no} {$row->consumer?->name} ({$row->cycles} open cycles)");
        }

        $this->newLine();
        $this->line("Open cycles without a previous reading: {$withoutPrevious}");
        $this->line("Open cycles for inactive consumers: {$inactiveConsumers}");
        $this->line("Open cycles without a linked consumer: {$orphaned}");

        return self::SUCCESS;
    }
}
