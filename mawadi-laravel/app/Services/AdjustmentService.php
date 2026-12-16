<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\BillingAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Administrator billing adjustments (legacy production/cashieradjustment.php),
 * with an audit record of every change.
 */
class AdjustmentService
{
    /**
     * Fields an administrator may adjust on a billing cycle.
     *
     * @var list<string>
     */
    public const ADJUSTABLE_FIELDS = [
        'prev_reading',
        'new_reading',
        'consume',
        'rate',
        'sc_discount',
        'ft_discount',
        'arrears',
        'installment_balance',
        'extra_materials',
        'penalty',
        'due_date',
    ];

    /**
     * @param  array<string, mixed>  $values
     */
    public function adjust(User $user, Billing $billing, array $values, string $reason): Billing
    {
        return DB::transaction(function () use ($user, $billing, $values, $reason) {
            $billing = Billing::query()->whereKey($billing->id)->lockForUpdate()->firstOrFail();

            if ($billing->status === Billing::STATUS_PAID) {
                throw new BillingRuleException('Paid bills cannot be adjusted.');
            }

            if ($billing->status === Billing::STATUS_VOID) {
                throw new BillingRuleException('Voided bills cannot be adjusted.');
            }

            $before = [];

            foreach (self::ADJUSTABLE_FIELDS as $field) {
                $before[$field] = $field === 'due_date'
                    ? $billing->due_date?->toDateString()
                    : (float) $billing->{$field};
            }

            $after = $before;

            foreach (self::ADJUSTABLE_FIELDS as $field) {
                if (array_key_exists($field, $values)) {
                    $after[$field] = $field === 'due_date'
                        ? ($values[$field] ? (string) $values[$field] : null)
                        : round((float) $values[$field], 2);
                }
            }

            // Consumption follows the readings when both are present and no
            // explicit consumption was submitted, as in the legacy editor.
            if (! array_key_exists('consume', $values)
                && array_key_exists('new_reading', $values)
                && array_key_exists('prev_reading', $values)) {
                $after['consume'] = round(max(0, (float) $values['new_reading'] - (float) $values['prev_reading']), 2);
            }

            $billing->update($after);

            BillingAdjustment::create([
                'billing_id' => $billing->id,
                'user_id' => $user->id,
                'username' => $user->username,
                'reason' => trim($reason),
                'before_values' => $before,
                'after_values' => $after,
            ]);

            return $billing->refresh();
        });
    }
}
