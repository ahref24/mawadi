<?php

namespace App\Services;

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\BillingAdjustment;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\ExtraMaterialCounter;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cashier collections (Phase 3), following the legacy cash desk in
 * production/srindex.php: one collection row per settled bill, older bills
 * bundled oldest-first, and linked receivable/deferred balances reduced by
 * the amounts snapshotted on the billing cycle.
 */
class CashierService
{
    public function __construct(private readonly BillingCalculator $calculator) {}

    /**
     * Settle one or more generated bills for a consumer, oldest first.
     *
     * The taxpayer must settle a prefix of the consumer's outstanding bills:
     * a newer bill cannot be paid while an older `C` bill remains unpaid,
     * mirroring the legacy `id <= selected transaction` settlement.
     *
     * @param  iterable<int>  $billingIds
     * @return Collection<int, Payment>
     */
    public function collectBillings(
        User $user,
        Consumer $consumer,
        iterable $billingIds,
        float $tendered,
        ?float $penaltyOverride = null,
        ?CarbonInterface $asOf = null,
    ): Collection {
        $ids = collect($billingIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new BillingRuleException('Select at least one bill to collect.');
        }

        return DB::transaction(function () use ($user, $consumer, $ids, $tendered, $penaltyOverride, $asOf) {
            $outstanding = Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_FOR_CASHIER)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $outstandingIds = $outstanding->pluck('id')->all();
            $selectedIds = $ids->intersect($outstandingIds)->values()->all();

            if (count($selectedIds) !== $ids->count()) {
                throw new BillingRuleException('One or more selected bills are not collectible for this consumer.');
            }

            $expectedPrefix = array_slice($outstandingIds, 0, count($selectedIds));

            if ($selectedIds !== $expectedPrefix) {
                throw new BillingRuleException('Older unpaid bills must be settled first.');
            }

            $bills = $outstanding->whereIn('id', $selectedIds)->values();
            $lastBill = $bills->last();

            $plans = $bills->map(function (Billing $bill) use ($lastBill, $penaltyOverride, $asOf) {
                $calculation = $this->calculator->calculateStored($bill, $asOf);
                $penalty = $bill->is($lastBill) && $penaltyOverride !== null
                    ? round($penaltyOverride, 2)
                    : $calculation->assessedPenalty;

                return [
                    'bill' => $bill,
                    'calculation' => $calculation,
                    'penalty' => $penalty,
                    'amount' => round($calculation->totalDue + $penalty, 2),
                ];
            });

            $total = round($plans->sum('amount'), 2);
            $tendered = round($tendered, 2);

            if ($tendered < $total) {
                throw new BillingRuleException('Tendered amount is less than the total due.');
            }

            $change = round($tendered - $total, 2);
            $now = now();
            $payments = collect();

            foreach ($plans as $plan) {
                /** @var Billing $bill */
                $bill = $plan['bill'];
                $calculation = $plan['calculation'];

                $payments->push(Payment::create([
                    'consumer_id' => $consumer->id,
                    'account_no' => $bill->account_no ?: $consumer->account_no,
                    'client_name' => $consumer->name,
                    'billing_id' => $bill->id,
                    'amount' => $plan['amount'],
                    'penalty' => $plan['penalty'],
                    'rate' => $calculation->rate,
                    'installment_balance' => $calculation->installmentBalance,
                    'arrears' => $calculation->arrears,
                    'sc_discount' => $calculation->scDiscount,
                    'ft_discount' => $calculation->ftDiscount,
                    'extra_materials' => $calculation->extraMaterials,
                    'tendered_amount' => $tendered,
                    'change_amount' => $change,
                    'payment_method' => 'Cash',
                    'payment_status' => Payment::STATUS_BILLING,
                    'billing_month' => $bill->new_reading_date?->format('M'),
                    'paid_on' => $now->toDateString(),
                    'paid_at' => $now,
                    'exported' => true,
                    'collected_by' => $user->username,
                ]));

                $previousPenalty = (float) $bill->penalty;

                if ($bill->is($lastBill)
                    && $penaltyOverride !== null
                    && abs($plan['penalty'] - $calculation->assessedPenalty) > 0.001) {
                    BillingAdjustment::create([
                        'billing_id' => $bill->id,
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'reason' => 'Cashier fine override during collection.',
                        'before_values' => ['penalty' => $previousPenalty],
                        'after_values' => ['penalty' => $plan['penalty']],
                    ]);
                }

                $bill->update([
                    'status' => Billing::STATUS_PAID,
                    'account_status' => Billing::ACCOUNT_PAID,
                    'ar' => 'N',
                    'penalty' => $plan['penalty'],
                    'print_cashier_date' => $now->toDateString(),
                    'print_cashier_user' => $user->username,
                ]);
            }

            $receiptNo = 'RCPT-'.str_pad((string) $payments->first()->id, 6, '0', STR_PAD_LEFT);
            Payment::query()->whereIn('id', $payments->pluck('id'))->update(['receipt_no' => $receiptNo]);
            $payments->each(fn (Payment $payment) => $payment->receipt_no = $receiptNo);

            $this->reduceLinkedBalances($consumer, $bills);

            // When every generated bill is settled, the arrears rolled into
            // the open cycle have been paid and must not be charged again.
            $remaining = Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_FOR_CASHIER)
                ->count();

            if ($remaining === 0) {
                Billing::query()
                    ->where('consumer_id', $consumer->id)
                    ->where('status', Billing::STATUS_OPEN)
                    ->update(['arrears' => 0]);
            }

            return $payments;
        });
    }

    /**
     * Collect an open other-receivable balance (legacy registration fees).
     */
    public function collectReceivable(User $user, Receivable $receivable, float $amount, float $tendered): Payment
    {
        return DB::transaction(function () use ($user, $receivable, $amount, $tendered) {
            $receivable = Receivable::query()->whereKey($receivable->id)->lockForUpdate()->firstOrFail();
            $amount = round($amount, 2);
            $tendered = round($tendered, 2);

            if (! $receivable->exported || (float) $receivable->amount <= 0) {
                throw new BillingRuleException('This receivable is already settled.');
            }

            if ($amount <= 0 || $amount > (float) $receivable->amount) {
                throw new BillingRuleException('Collection amount must be between zero and the open balance.');
            }

            if ($tendered < $amount) {
                throw new BillingRuleException('Tendered amount is less than the collection amount.');
            }

            $payment = $this->createPayment($user, $receivable->consumer, $receivable->account_no, null, $amount, Payment::STATUS_REGISTRATION, $tendered);

            $remaining = round((float) $receivable->amount - $amount, 2);
            $receivable->update([
                'amount' => $remaining,
                'exported' => $remaining > 0,
            ]);

            return $payment;
        });
    }

    /**
     * Collect an open other deferred credit (legacy ODC, including EMAT).
     */
    public function collectDeferredCredit(User $user, DeferredCredit $credit, float $amount, float $tendered): Payment
    {
        return DB::transaction(function () use ($user, $credit, $amount, $tendered) {
            $credit = DeferredCredit::query()->whereKey($credit->id)->lockForUpdate()->firstOrFail();
            $amount = round($amount, 2);
            $tendered = round($tendered, 2);

            if (! $credit->exported || (float) $credit->amount <= 0) {
                throw new BillingRuleException('This deferred credit is already settled.');
            }

            if ($amount <= 0 || $amount > (float) $credit->amount) {
                throw new BillingRuleException('Collection amount must be between zero and the open balance.');
            }

            if ($tendered < $amount) {
                throw new BillingRuleException('Tendered amount is less than the collection amount.');
            }

            $payment = $this->createPayment($user, $credit->consumer, $credit->account_no, null, $amount, Payment::STATUS_DEFERRED, $tendered, $credit->items);

            $remaining = round((float) $credit->amount - $amount, 2);
            $credit->update([
                'amount' => $remaining,
                'exported' => $remaining > 0,
            ]);

            if ($remaining <= 0 && strtoupper((string) $credit->credit_tag) === 'EMAT' && $credit->consumer_id !== null) {
                ExtraMaterialCounter::query()
                    ->where('consumer_id', $credit->consumer_id)
                    ->update(['is_shown' => false, 'amount' => 0]);
            }

            return $payment;
        });
    }

    /**
     * Walk-in other business income with no consumer account (legacy OBI).
     */
    public function collectOtherIncome(User $user, string $payerName, float $amount, float $tendered, ?string $description = null): Payment
    {
        return DB::transaction(function () use ($user, $payerName, $amount, $tendered, $description) {
            $amount = round($amount, 2);
            $tendered = round($tendered, 2);

            if (trim($payerName) === '') {
                throw new BillingRuleException('Enter the payer name.');
            }

            if ($amount <= 0) {
                throw new BillingRuleException('Collection amount must be greater than zero.');
            }

            if ($tendered < $amount) {
                throw new BillingRuleException('Tendered amount is less than the collection amount.');
            }

            return $this->createPayment($user, null, null, trim($payerName), $amount, Payment::STATUS_OTHER, $tendered, $description);
        });
    }

    /**
     * Mark a consumer's long-overdue generated bills as disconnected.
     * Legacy rule: `C` bills with a due date at least two months past.
     */
    public function markDisconnected(Consumer $consumer): int
    {
        return Billing::query()
            ->where('consumer_id', $consumer->id)
            ->where('status', Billing::STATUS_FOR_CASHIER)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->subMonths(2)->toDateString())
            ->update(['status' => Billing::STATUS_DISCONNECTED]);
    }

    /**
     * Collect the reconnection fee and return disconnected bills to the
     * cashier queue (legacy DC -> C).
     */
    public function reconnect(User $user, Consumer $consumer, float $tendered): Payment
    {
        return DB::transaction(function () use ($user, $consumer, $tendered) {
            $fee = Payment::RECONNECTION_FEE;
            $tendered = round($tendered, 2);

            Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_DISCONNECTED)
                ->lockForUpdate()
                ->get();

            $hasDisconnected = Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_DISCONNECTED)
                ->exists();

            if (! $hasDisconnected) {
                throw new BillingRuleException('This consumer has no disconnected bills to reconnect.');
            }

            if ($tendered < $fee) {
                throw new BillingRuleException('Tendered amount is less than the reconnection fee.');
            }

            $payment = $this->createPayment(
                $user,
                $consumer,
                $consumer->account_no,
                $consumer->name,
                $fee,
                Payment::STATUS_OTHER,
                $tendered,
                'RE-CONNECTION',
            );

            Billing::query()
                ->where('consumer_id', $consumer->id)
                ->where('status', Billing::STATUS_DISCONNECTED)
                ->update(['status' => Billing::STATUS_FOR_CASHIER]);

            return $payment;
        });
    }

    /**
     * Reduce receivable/deferred balances by the REG/OR/EMAT amounts
     * snapshotted on the settled billing cycles (legacy bayad1 behaviour).
     *
     * @param  Collection<int, Billing>  $bills
     */
    private function reduceLinkedBalances(Consumer $consumer, Collection $bills): void
    {
        $regOr = round($bills->sum(fn (Billing $bill) => (float) $bill->reg_or), 2);
        $regOdc = round($bills->sum(fn (Billing $bill) => (float) $bill->reg_odc), 2);
        $extraMaterials = round($bills->sum(fn (Billing $bill) => (float) $bill->extra_materials), 2);

        if ($regOr > 0) {
            $this->reduceReceivables($consumer->id, $regOr);
        }

        if ($regOdc > 0) {
            $this->reduceDeferredCredits($consumer->id, 'REG', $regOdc);
        }

        if ($extraMaterials > 0) {
            $this->reduceDeferredCredits($consumer->id, 'EMAT', $extraMaterials);
        }
    }

    private function reduceReceivables(int $consumerId, float $amount): void
    {
        $rows = Receivable::query()
            ->where('consumer_id', $consumerId)
            ->open()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            if ($amount <= 0) {
                break;
            }

            $applied = min($amount, (float) $row->amount);
            $remaining = round((float) $row->amount - $applied, 2);
            $row->update(['amount' => $remaining, 'exported' => $remaining > 0]);
            $amount = round($amount - $applied, 2);
        }
    }

    private function reduceDeferredCredits(int $consumerId, string $tag, float $amount): void
    {
        $rows = DeferredCredit::query()
            ->where('consumer_id', $consumerId)
            ->whereRaw('UPPER(credit_tag) = ?', [$tag])
            ->open()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            if ($amount <= 0) {
                break;
            }

            $applied = min($amount, (float) $row->amount);
            $remaining = round((float) $row->amount - $applied, 2);
            $row->update(['amount' => $remaining, 'exported' => $remaining > 0]);
            $amount = round($amount - $applied, 2);
        }
    }

    private function createPayment(
        User $user,
        ?Consumer $consumer,
        ?string $accountNo,
        ?string $clientName,
        float $amount,
        string $status,
        float $tendered,
        ?string $materialName = null,
    ): Payment {
        $now = now();

        $payment = Payment::create([
            'consumer_id' => $consumer?->id,
            'account_no' => $accountNo,
            'client_name' => $clientName ?: $consumer?->name,
            'material_name' => $materialName,
            'amount' => $amount,
            'tendered_amount' => $tendered,
            'change_amount' => round($tendered - $amount, 2),
            'payment_method' => 'Cash',
            'payment_status' => $status,
            'paid_on' => $now->toDateString(),
            'paid_at' => $now,
            'exported' => true,
            'collected_by' => $user->username,
        ]);

        $payment->update([
            'receipt_no' => 'RCPT-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
        ]);

        return $payment->refresh();
    }
}
