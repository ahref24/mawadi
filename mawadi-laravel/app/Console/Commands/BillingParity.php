<?php

namespace App\Console\Commands;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Services\BillingCalculator;
use Illuminate\Console\Command;

class BillingParity extends Command
{
    protected $signature = 'mawadi:billing-parity
                            {--limit=20 : Number of sample differences to print}';

    protected $description = 'Compare stored legacy billing rates and penalties against the Phase 2 calculator';

    public function handle(BillingCalculator $calculator): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $checked = 0;
        $rateMismatches = 0;
        $penaltyMismatches = 0;
        $missing = 0;
        $samples = [];

        Billing::query()
            ->with('consumer')
            ->whereNotNull('consumer_id')
            ->whereNotNull('consume')
            ->where('consume', '>', 0)
            ->whereNotNull('rate')
            ->where('rate', '>', 0)
            ->orderBy('id')
            ->chunkById(500, function ($billings) use (
                $calculator,
                $limit,
                &$checked,
                &$rateMismatches,
                &$penaltyMismatches,
                &$missing,
                &$samples,
            ) {
                foreach ($billings as $billing) {
                    $checked++;

                    $manualException = $billing->new_register === 'Y'
                        && ($billing->start_day ?? 0) >= 11
                        && (float) $billing->consume >= 1
                        && (float) $billing->consume <= 9;

                    if (! $manualException) {
                        try {
                            $expectedRate = $calculator->tariffRate($billing->consumer, (float) $billing->consume);
                        } catch (BillingRuleException $exception) {
                            $missing++;
                            if (count($samples) < $limit) {
                                $samples[] = "Billing {$billing->id} ({$billing->account_no}): {$exception->getMessage()}";
                            }

                            continue;
                        }

                        $storedRate = round((float) $billing->rate, 2);
                        if (abs($storedRate - $expectedRate) >= 0.01) {
                            $rateMismatches++;
                            if (count($samples) < $limit) {
                                $samples[] = "Billing {$billing->id} ({$billing->account_no}): rate stored {$storedRate}, tariff {$expectedRate} for {$billing->consume} m³";
                            }
                        }
                    }

                    $expectedPenalty = $calculator->calculateStored($billing)->penalty;
                    $storedPenalty = round((float) $billing->penalty, 2);

                    if (abs($storedPenalty - $expectedPenalty) >= 0.01) {
                        $penaltyMismatches++;
                        if (count($samples) < $limit) {
                            $samples[] = "Billing {$billing->id} ({$billing->account_no}): penalty stored {$storedPenalty}, invoice formula {$expectedPenalty}";
                        }
                    }
                }
            });

        $this->info("Checked {$checked} billing rows.");
        $this->line("Rate mismatches: {$rateMismatches}");
        $this->line("Penalty mismatches: {$penaltyMismatches}");
        $this->line("Missing tariffs: {$missing}");

        if ($samples !== []) {
            $this->newLine();
            $this->comment('Sample differences:');
            foreach ($samples as $sample) {
                $this->line(" - {$sample}");
            }
        }

        return self::SUCCESS;
    }
}
