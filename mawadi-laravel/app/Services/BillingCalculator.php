<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Tariff;
use App\Support\BillingCalculation;
use Carbon\CarbonInterface;

/**
 * Applies the legacy Mawadi water-billing rules in one place.
 *
 * Rules reproduced from production/trans_view.php and production/printall.php:
 * - consumption is present minus previous reading;
 * - the base charge comes from the residential or commercial tariff bracket;
 * - the 5% senior discount only applies to Residential accounts at <= 30 m³;
 * - the 2% franchise discount applies to the base charge;
 * - the printed penalty is 10% of (base - senior - franchise);
 * - arrears, installment balance and extra materials are added to the total;
 * - newly registered accounts starting on day 11 or later with 1-9 m³ use a
 *   manually entered amount as the base charge (legacy special case).
 */
class BillingCalculator
{
    public const SENIOR_DISCOUNT_RATE = 0.05;

    public const FRANCHISE_DISCOUNT_RATE = 0.02;

    public const PENALTY_RATE = 0.10;

    public const SENIOR_CONSUME_LIMIT = 30;

    /**
     * Calculate a new reading from the tariff table.
     */
    public function calculateReading(
        Consumer $consumer,
        float $consume,
        ?float $manualRate = null,
        float $arrears = 0,
        float $installmentBalance = 0,
        float $extraMaterials = 0,
        ?CarbonInterface $dueDate = null,
        bool $newRegister = false,
        ?int $startDay = null,
        ?CarbonInterface $asOf = null,
    ): BillingCalculation {
        $consume = round(max(0, $consume), 2);
        $manualRateApplied = $newRegister
            && ($startDay ?? 0) >= 11
            && $consume >= 1
            && $consume <= 9;

        if ($manualRateApplied) {
            if ($manualRate === null || $manualRate <= 0) {
                throw new BillingRuleException(
                    'A manual rate is required for this new registration reading.',
                );
            }

            $rate = round($manualRate, 2);
        } else {
            $rate = $this->tariffRate($consumer, $consume);
        }

        $scDiscount = $this->seniorDiscount($consumer, $consume, $rate);
        $ftDiscount = $this->franchiseDiscount($consumer, $rate);

        return $this->make(
            consume: $consume,
            rate: $rate,
            scDiscount: $scDiscount,
            ftDiscount: $ftDiscount,
            arrears: $arrears,
            installmentBalance: $installmentBalance,
            extraMaterials: $extraMaterials,
            dueDate: $dueDate,
            asOf: $asOf,
            manualRateApplied: $manualRateApplied,
        );
    }

    /**
     * Recalculate totals from values already stored on a captured bill.
     *
     * This keeps tariff changes from silently altering a reading that was
     * already recorded, matching the legacy snapshots.
     */
    public function calculateStored(Billing $billing, ?CarbonInterface $asOf = null): BillingCalculation
    {
        return $this->make(
            consume: (float) $billing->consume,
            rate: (float) $billing->rate,
            scDiscount: (float) $billing->sc_discount,
            ftDiscount: (float) $billing->ft_discount,
            arrears: (float) $billing->arrears,
            installmentBalance: (float) $billing->installment_balance,
            extraMaterials: (float) $billing->extra_materials,
            dueDate: $billing->due_date,
            asOf: $asOf,
            manualRateApplied: false,
        );
    }

    /**
     * Resolve the tariff rate for a consumer type. Government accounts use the
     * commercial schedule because the legacy application only maintained
     * residential and commercial tariff tables.
     */
    public function tariffRate(Consumer $consumer, float $consume): float
    {
        if ($consume <= 0) {
            return 0.0;
        }

        $type = $consumer->isResidential()
            ? Tariff::TYPE_RESIDENTIAL
            : Tariff::TYPE_COMMERCIAL;

        $rate = Tariff::rateFor($type, (int) round($consume));

        if ($rate === null) {
            throw new BillingRuleException(
                "No {$type} tariff is configured for {$consume} m³.",
            );
        }

        return round($rate, 2);
    }

    public function seniorDiscount(Consumer $consumer, float $consume, float $rate): float
    {
        if (! $consumer->has_senior_discount || ! $consumer->isResidential()) {
            return 0.0;
        }

        if ($consume > self::SENIOR_CONSUME_LIMIT) {
            return 0.0;
        }

        return round($rate * self::SENIOR_DISCOUNT_RATE, 2);
    }

    public function franchiseDiscount(Consumer $consumer, float $rate): float
    {
        if (! $consumer->has_franchise_discount) {
            return 0.0;
        }

        return round($rate * self::FRANCHISE_DISCOUNT_RATE, 2);
    }

    private function make(
        float $consume,
        float $rate,
        float $scDiscount,
        float $ftDiscount,
        float $arrears,
        float $installmentBalance,
        float $extraMaterials,
        ?CarbonInterface $dueDate,
        ?CarbonInterface $asOf,
        bool $manualRateApplied,
    ): BillingCalculation {
        $rate = round(max(0, $rate), 2);
        $scDiscount = round(max(0, $scDiscount), 2);
        $ftDiscount = round(max(0, $ftDiscount), 2);
        $arrears = round($arrears, 2);
        $installmentBalance = round($installmentBalance, 2);
        $extraMaterials = round($extraMaterials, 2);

        $penaltyBase = max(0, $rate - $scDiscount - $ftDiscount);
        $penalty = round($penaltyBase * self::PENALTY_RATE, 2);
        $totalDue = round(
            $rate - $scDiscount - $ftDiscount
                + $arrears
                + $installmentBalance
                + $extraMaterials,
            2,
        );
        $totalAfterDue = round($totalDue + $penalty, 2);

        $asOf ??= now();
        $isPastDue = $dueDate !== null
            && $dueDate->copy()->startOfDay()->lt($asOf->copy()->startOfDay());
        $assessedPenalty = $isPastDue ? $penalty : 0.0;

        return new BillingCalculation(
            consume: $consume,
            rate: $rate,
            scDiscount: $scDiscount,
            ftDiscount: $ftDiscount,
            arrears: $arrears,
            installmentBalance: $installmentBalance,
            extraMaterials: $extraMaterials,
            totalDue: $totalDue,
            penalty: $penalty,
            totalAfterDue: $totalAfterDue,
            assessedPenalty: $assessedPenalty,
            totalNow: round($totalDue + $assessedPenalty, 2),
            manualRateApplied: $manualRateApplied,
        );
    }
}
