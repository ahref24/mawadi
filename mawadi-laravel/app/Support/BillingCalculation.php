<?php

namespace App\Support;

/**
 * Immutable result of applying the Mawadi tariff, discount and penalty rules.
 */
final class BillingCalculation
{
    public function __construct(
        public readonly float $consume,
        public readonly float $rate,
        public readonly float $scDiscount,
        public readonly float $ftDiscount,
        public readonly float $arrears,
        public readonly float $installmentBalance,
        public readonly float $extraMaterials,
        public readonly float $totalDue,
        public readonly float $penalty,
        public readonly float $totalAfterDue,
        public readonly float $assessedPenalty,
        public readonly float $totalNow,
        public readonly bool $manualRateApplied = false,
    ) {}

    /**
     * @return array<string, float|bool>
     */
    public function toArray(): array
    {
        return [
            'consume' => $this->consume,
            'rate' => $this->rate,
            'sc_discount' => $this->scDiscount,
            'ft_discount' => $this->ftDiscount,
            'arrears' => $this->arrears,
            'installment_balance' => $this->installmentBalance,
            'extra_materials' => $this->extraMaterials,
            'total_due' => $this->totalDue,
            'penalty' => $this->penalty,
            'total_after_due' => $this->totalAfterDue,
            'assessed_penalty' => $this->assessedPenalty,
            'total_now' => $this->totalNow,
            'manual_rate_applied' => $this->manualRateApplied,
        ];
    }
}
