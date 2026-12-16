<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\ExtraMaterialCounter;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Finalizes captured readings into payable bills for the cashier.
 *
 * Extra-materials installments (legacy EMAT deferred credits, split over
 * three bills) are attached here: the consumer's active counter adds one
 * installment to the bill and advances its count at generation time.
 */
class BillingService
{
    public function __construct(private readonly BillingCalculator $calculator) {}

    public function generate(Billing $billing, User $user, ?CarbonInterface $asOf = null): Billing
    {
        if ($billing->status !== Billing::STATUS_PENDING) {
            throw new BillingRuleException('Only a captured reading can be generated into a bill.');
        }

        if ($billing->consumer === null) {
            throw new BillingRuleException('This billing row is not linked to a consumer.');
        }

        return DB::transaction(function () use ($billing, $user, $asOf) {
            $billing = Billing::query()->whereKey($billing->id)->lockForUpdate()->firstOrFail();

            $counter = ExtraMaterialCounter::query()
                ->where('consumer_id', $billing->consumer_id)
                ->where('is_shown', true)
                ->where('count', '<', 3)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($counter !== null) {
                $billing->update([
                    'extra_materials' => round((float) $billing->extra_materials + (float) $counter->amount, 2),
                ]);
            }

            $calculation = $this->calculator->calculateStored($billing, $asOf);

            $billing->update([
                'penalty' => $calculation->assessedPenalty,
                'status' => Billing::STATUS_FOR_CASHIER,
                'billed_by' => $user->username,
                'billed_at' => now(),
                'print_datetime' => now()->format('d-m-Y h:i:sa'),
                'print_user' => $user->username,
            ]);

            Billing::query()
                ->where('consumer_id', $billing->consumer_id)
                ->where('status', Billing::STATUS_OPEN)
                ->where('prev_reading', $billing->new_reading)
                ->update([
                    'arrears' => $calculation->totalAfterDue,
                    'installment_balance' => $billing->installment_balance ?? 0,
                ]);

            if ($counter !== null) {
                $newCount = $counter->count + 1;
                $counter->update([
                    'count' => $newCount,
                    'is_shown' => $newCount < 3,
                ]);
            }

            return $billing->refresh()->load('consumer');
        });
    }
}
