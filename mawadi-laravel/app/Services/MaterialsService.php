<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\ExtraMaterialCounter;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Extra-materials charges (legacy EMAT deferred credits). The charged
 * amount is split over three bills: the counter stores one installment
 * (amount / 3) and BillingService attaches it at generation time.
 */
class MaterialsService
{
    public const INSTALLMENTS = 3;

    public function chargeExtraMaterials(User $user, Consumer $consumer, Material $material, float $amount): DeferredCredit
    {
        return DB::transaction(function () use ($consumer, $material, $amount) {
            if (! $material->is_shown) {
                throw new BillingRuleException('This material is not available for charging.');
            }

            if ($amount <= 0) {
                throw new BillingRuleException('Charge amount must be greater than zero.');
            }

            $activeCounter = ExtraMaterialCounter::query()
                ->where('consumer_id', $consumer->id)
                ->where('is_shown', true)
                ->where('count', '<', self::INSTALLMENTS)
                ->lockForUpdate()
                ->exists();

            if ($activeCounter) {
                throw new BillingRuleException('This consumer already has an active extra-materials plan.');
            }

            $credit = DeferredCredit::create([
                'consumer_id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'amount' => round($amount, 2),
                'items' => $material->code ?: $material->name,
                'credit_tag' => 'EMAT',
                'recorded_on' => now()->toDateString(),
                'exported' => true,
            ]);

            ExtraMaterialCounter::create([
                'consumer_id' => $consumer->id,
                'account_no' => $consumer->account_no,
                'amount' => round($amount / self::INSTALLMENTS, 2),
                'count' => 0,
                'is_shown' => true,
            ]);

            return $credit;
        });
    }

    /**
     * Void an open deferred credit. EMAT credits also hide the consumer's
     * extra-materials counter, as in the legacy editor.
     */
    public function voidCredit(DeferredCredit $credit): void
    {
        DB::transaction(function () use ($credit) {
            $credit->update(['exported' => false]);

            if (strtoupper((string) $credit->credit_tag) === 'EMAT' && $credit->consumer_id !== null) {
                ExtraMaterialCounter::query()
                    ->where('consumer_id', $credit->consumer_id)
                    ->update(['is_shown' => false]);
            }
        });
    }
}
