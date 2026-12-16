<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\Consumer;
use App\Models\User;
use App\Support\BillingCalculation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Captures meter readings and creates the next open cycle for a consumer.
 */
class ReadingService
{
    public function __construct(private readonly BillingCalculator $calculator) {}

    /**
     * @param  array{new_reading: string|float|int, reading_date: string, due_date?: string|null, manual_rate?: string|float|int|null}  $data
     */
    public function capture(Billing $billing, array $data, User $user): Billing
    {
        if ($billing->status !== Billing::STATUS_OPEN) {
            throw new BillingRuleException('Only an open reading cycle can be captured.');
        }

        if ($billing->consumer === null) {
            throw new BillingRuleException('This billing row is not linked to a consumer.');
        }

        $consumer = $billing->consumer;
        $readingDate = CarbonImmutable::parse($data['reading_date'])->startOfDay();
        $newReading = round((float) $data['new_reading'], 2);
        $previousReading = round((float) ($billing->prev_reading ?? 0), 2);

        if ($newReading < $previousReading) {
            throw new BillingRuleException(
                'The present reading cannot be lower than the previous reading.',
            );
        }

        $hasOtherOpenCycle = Billing::query()
            ->where('consumer_id', $billing->consumer_id)
            ->where('status', Billing::STATUS_OPEN)
            ->whereKeyNot($billing->getKey())
            ->exists();

        if ($hasOtherOpenCycle) {
            throw new BillingRuleException(
                'This consumer has more than one open cycle. Reconcile the duplicate cycles before entering a reading.',
            );
        }

        $consume = $previousReading <= 0
            ? $newReading
            : round($newReading - $previousReading, 2);

        $dueDate = filled($data['due_date'] ?? null)
            ? CarbonImmutable::parse($data['due_date'])->startOfDay()
            : $readingDate->addDays(10);

        if ($dueDate->lt($readingDate)) {
            throw new BillingRuleException('The due date cannot be before the reading date.');
        }

        $manualRate = filled($data['manual_rate'] ?? null)
            ? (float) $data['manual_rate']
            : null;

        $calculation = $this->calculator->calculateReading(
            consumer: $consumer,
            consume: $consume,
            manualRate: $manualRate,
            arrears: (float) $billing->arrears,
            installmentBalance: (float) $billing->installment_balance,
            extraMaterials: (float) $billing->extra_materials,
            dueDate: $dueDate,
            newRegister: strtoupper((string) $billing->new_register) === 'Y',
            startDay: $billing->start_day,
        );

        return DB::transaction(function () use (
            $billing,
            $consumer,
            $calculation,
            $newReading,
            $readingDate,
            $dueDate,
            $user,
        ) {
            $billing->update([
                'new_reading_date' => $readingDate->toDateString(),
                'new_reading' => $newReading,
                'consume' => $calculation->consume,
                'rate' => $calculation->rate,
                'sc_discount' => $calculation->scDiscount,
                'ft_discount' => $calculation->ftDiscount,
                'penalty' => 0,
                'due_date' => $dueDate->toDateString(),
                'status' => Billing::STATUS_PENDING,
                'ar' => 'Y',
                'reading_entered_by' => $user->username,
                'reading_entered_at' => now(),
            ]);

            $this->createNextCycle($billing, $consumer, $calculation, $newReading, $readingDate);

            return $billing->refresh()->load('consumer');
        });
    }

    private function createNextCycle(
        Billing $billing,
        Consumer $consumer,
        BillingCalculation $calculation,
        float $newReading,
        CarbonImmutable $readingDate,
    ): Billing {
        return Billing::query()->create([
            'consumer_id' => $consumer->id,
            'account_no' => $billing->account_no ?: $consumer->account_no,
            'zone' => $billing->zone ?: $consumer->reader_id,
            'start_day' => $readingDate->day,
            'prev_reading_date' => $readingDate->toDateString(),
            'prev_reading' => $newReading,
            'new_reading_date' => null,
            'new_reading' => null,
            'consume' => null,
            'rate' => null,
            'penalty' => 0,
            'sc_discount' => null,
            'ft_discount' => null,
            'arrears' => $calculation->totalAfterDue,
            'installment_balance' => $billing->installment_balance ?? 0,
            'extra_materials' => 0,
            'status' => Billing::STATUS_OPEN,
            'new_register' => 'N',
            'is_active' => true,
        ]);
    }
}
