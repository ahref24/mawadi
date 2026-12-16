<?php

namespace App\Console\Commands;

use App\Support\LegacyDate;
use App\Support\LegacyValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportLegacyData extends Command
{
    protected $signature = 'mawadi:import-legacy
                            {--fresh : Empty the target tables before importing}';

    protected $description = 'Import legacy Mawadi tables from the `legacy` connection into the new schema';

    /** @var array<string, array{count: int, samples: array<int, string>}> */
    private array $warnings = [];

    /** @var array<string, int> */
    private array $accountMap = [];

    /** @var array<int, int> */
    private array $billingIds = [];

    private int $missingBillingRefs = 0;

    public function handle(): int
    {
        $target = DB::connection();
        $legacy = DB::connection('legacy');

        try {
            $legacy->getPdo();
        } catch (Throwable $e) {
            $this->error('Cannot connect to the legacy staging database: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! Schema::hasTable('consumers') || ! Schema::hasTable('billings')) {
            $this->error('Run `php artisan migrate` before importing.');

            return self::FAILURE;
        }

        if (! $this->option('fresh') && DB::table('consumers')->exists()) {
            $this->error('Target tables already contain data. Re-run with --fresh to replace them.');

            return self::FAILURE;
        }

        $this->truncateTargets();

        $this->importUsers($legacy);
        $this->importConsumers($legacy);
        $this->importTariffs($legacy);
        $this->importBillings($legacy);
        $this->importPayments($legacy);
        $this->importMaterials($legacy);
        $this->importExtraMaterials($legacy);
        $this->importReceivables($legacy);
        $this->importDeferredCredits($legacy);
        $this->importRegistrationFees($legacy);
        $this->importOtherBusinessIncome($legacy);
        $this->importArrears($legacy);
        $this->importMeterReadings($legacy);
        $this->importMobileAccounts($legacy);

        $this->newLine();
        $this->reportWarnings();

        return $this->verifyCounts($legacy) ? self::SUCCESS : self::FAILURE;
    }

    private function truncateTargets(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'payments',
            'billings',
            'receivables',
            'deferred_credits',
            'extra_material_counters',
            'material_stocks',
            'materials',
            'tariffs',
            'meter_readings',
            'arrears',
            'other_business_incomes',
            'registration_fees',
            'mobile_accounts',
            'consumers',
            'users',
        ] as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();
    }

    private function importUsers(object $legacy): void
    {
        $rows = $legacy->table('member')->orderBy('logid')->get();

        foreach ($rows as $row) {
            DB::table('users')->insert([
                'id' => $row->logid,
                'name' => trim((string) $row->name),
                'username' => trim((string) $row->username),
                'email' => null,
                'password' => Hash::make((string) $row->password),
                'role' => trim((string) $row->status) === 'AD' ? 'AD' : 'CS',
                'is_active' => LegacyValue::active($row->isdelete),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Users imported: {$rows->count()}");
    }

    private function importConsumers(object $legacy): void
    {
        $count = 0;

        $legacy->table('mawadi_consumer_info')->orderBy('idinfo')->chunk(500, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $batch[] = [
                    'id' => $row->idinfo,
                    'account_no' => trim((string) $row->consumer_id),
                    'consumer_type' => LegacyValue::stringOrNull($row->consumer_type) ?? 'Residential',
                    'name' => trim((string) $row->consumer_name),
                    'location' => LegacyValue::stringOrNull($row->consumer_location),
                    'contacts' => LegacyValue::stringOrNull($row->consumer_contacts),
                    'reader_id' => LegacyValue::stringOrNull($row->consumer_reader_id),
                    'meter_id' => LegacyValue::stringOrNull($row->meter_id),
                    'is_registered' => LegacyValue::active($row->isregistered),
                    'has_senior_discount' => LegacyValue::active($row->isdisc),
                    'has_franchise_discount' => LegacyValue::active($row->isdiscountfranchise),
                    'payment_mode' => LegacyValue::stringOrNull($row->payment_mode),
                    'is_active' => LegacyValue::active($row->isdelete_info),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('consumers')->insert($batch);
            $count += count($batch);
        });

        $this->accountMap = DB::table('consumers')->pluck('id', 'account_no')->all();

        $this->info("Consumers imported: {$count}");
    }

    private function importTariffs(object $legacy): void
    {
        $imported = 0;

        foreach ([
            'consume_rate' => 'residential',
            'consume_rate_comercial' => 'commercial',
        ] as $table => $type) {
            $legacy->table($table)->orderBy('id')->chunk(500, function ($rows) use ($type, &$imported) {
                $batch = [];

                foreach ($rows as $row) {
                    $consume = LegacyValue::intOrNull($row->consume);

                    if ($consume === null) {
                        $this->warnValue("{$type}.tariff.consume", (string) $row->consume);

                        continue;
                    }

                    $batch[] = [
                        'type' => $type,
                        'bracket' => LegacyValue::intOrNull($row->count),
                        'consume' => $consume,
                        'rate' => LegacyValue::decimal($row->rate, 0),
                        'is_shown' => LegacyValue::active($row->rshow),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if ($batch !== []) {
                    DB::table('tariffs')->insert($batch);
                    $imported += count($batch);
                }
            });
        }

        $this->info("Tariff rows imported: {$imported}");
    }

    private function importBillings(object $legacy): void
    {
        $count = 0;

        $legacy->table('mawadi_transaction')->orderBy('id')->chunk(500, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $account = trim((string) $row->consumer_id);

                $batch[] = [
                    'id' => $row->id,
                    'consumer_id' => $this->accountMap[$account] ?? null,
                    'account_no' => $account,
                    'zone' => LegacyValue::stringOrNull($row->consume_zone),
                    'start_day' => LegacyValue::intOrNull($row->start_day),
                    'prev_reading_date' => $this->date($row->prev_reading_date, 'billings.prev_reading_date'),
                    'prev_reading' => LegacyValue::decimal($row->prev_reading),
                    'new_reading_date' => $this->date($row->new_reading_date, 'billings.new_reading_date'),
                    'new_reading' => LegacyValue::decimal($row->consumer_new_reading),
                    'consume' => LegacyValue::decimal($row->consume),
                    'rate' => LegacyValue::decimal($row->rates),
                    'penalty' => LegacyValue::decimal($row->penalty, 0),
                    'sc_discount' => LegacyValue::decimal($row->scdiscount),
                    'ft_discount' => LegacyValue::decimal($row->ftdiscount),
                    'arrears' => LegacyValue::decimal($row->arrears, 0),
                    'installment_balance' => LegacyValue::decimal($row->insbal, 0),
                    'extra_materials' => LegacyValue::decimal($row->extra_mat),
                    'ar' => LegacyValue::stringOrNull($row->ar),
                    'reg_or' => LegacyValue::decimal($row->regor),
                    'reg_odc' => LegacyValue::decimal($row->regodc),
                    'status' => LegacyValue::stringOrNull($row->tran_show) ?? 'Y',
                    'account_status' => LegacyValue::stringOrNull($row->account_status),
                    'new_register' => LegacyValue::stringOrNull($row->new_register),
                    'due_date' => $this->date($row->due_date, 'billings.due_date'),
                    'is_active' => LegacyValue::active($row->isdelete),
                    'print_datetime' => LegacyValue::stringOrNull($row->printdatentime),
                    'print_user' => LegacyValue::stringOrNull($row->printusername),
                    'print_cashier_date' => $this->date($row->printcashierdate, 'billings.print_cashier_date'),
                    'print_cashier_user' => LegacyValue::stringOrNull($row->printcashieruser),
                    'show_date' => $this->date($row->show_date, 'billings.show_date'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('billings')->insert($batch);
            $count += count($batch);
        });

        $this->billingIds = DB::table('billings')->pluck('id')->flip()->all();

        $this->info("Billing cycles imported: {$count}");
    }

    private function importPayments(object $legacy): void
    {
        $count = 0;

        $legacy->table('cash_collection')->orderBy('id')->chunk(500, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $account = trim((string) $row->client_id);
                $billingRef = LegacyValue::intOrNull($row->transaction_id);

                if ($billingRef !== null && ! isset($this->billingIds[$billingRef])) {
                    $this->missingBillingRefs++;
                    $billingRef = null;
                }

                $batch[] = [
                    'id' => $row->id,
                    'consumer_id' => $this->accountMap[$account] ?? null,
                    'account_no' => $account,
                    'client_name' => LegacyValue::stringOrNull($row->client_name),
                    'billing_id' => $billingRef,
                    'material_name' => LegacyValue::stringOrNull($row->mat_name),
                    'amount' => LegacyValue::decimal($row->amount_r, 0),
                    'penalty' => LegacyValue::decimal($row->penalty),
                    'rate' => LegacyValue::decimal($row->rates),
                    'installment_balance' => LegacyValue::decimal($row->insbal, 0),
                    'arrears' => LegacyValue::decimal($row->tran_arrears, 0),
                    'sc_discount' => LegacyValue::decimal($row->scdisc, 0),
                    'ft_discount' => LegacyValue::decimal($row->ftdisc, 0),
                    'extra_materials' => LegacyValue::decimal($row->extra_materials, 0),
                    'payment_status' => LegacyValue::stringOrNull($row->payment_status),
                    'billing_month' => LegacyValue::stringOrNull($row->billing_month),
                    'paid_on' => $this->date($row->date_inserted, 'payments.paid_on'),
                    'exported' => LegacyValue::active($row->exportme),
                    'paid_at' => $this->dateTime($row->dateNtimeinserted, 'payments.paid_at'),
                    'collected_by' => LegacyValue::stringOrNull($row->username_inserted),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('payments')->insert($batch);
            $count += count($batch);
        });

        $this->info("Payments imported: {$count}");
    }

    private function importMaterials(object $legacy): void
    {
        $materials = $legacy->table('matss')->orderBy('id')->get();
        $stocks = $legacy->table('mat_inventory')->orderBy('id')->get();

        foreach ($materials as $row) {
            DB::table('materials')->insert([
                'id' => $row->id,
                'code' => LegacyValue::stringOrNull($row->mat_code),
                'name' => trim((string) $row->mat_name),
                'amount' => LegacyValue::decimal($row->mat_amount, 0),
                'is_shown' => LegacyValue::active($row->isshow),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($stocks as $row) {
            DB::table('material_stocks')->insert([
                'id' => $row->id,
                'material_name' => trim((string) $row->mat_name),
                'quantity' => LegacyValue::decimal($row->mat_qty, 0),
                'recorded_on' => $this->date($row->date_inserted, 'material_stocks.recorded_on'),
                'exported' => LegacyValue::active($row->export),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info('Materials imported: '.$materials->count().', stock rows: '.$stocks->count());
    }

    private function importExtraMaterials(object $legacy): void
    {
        $rows = $legacy->table('extra_materials_counter')->orderBy('id')->get();

        foreach ($rows as $row) {
            $account = trim((string) $row->client_id);

            DB::table('extra_material_counters')->insert([
                'id' => $row->id,
                'consumer_id' => $this->accountMap[$account] ?? null,
                'account_no' => $account,
                'amount' => LegacyValue::decimal($row->amount, 0),
                'count' => LegacyValue::intOrNull($row->count) ?? 0,
                'is_shown' => LegacyValue::active($row->isshow),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Extra material counters imported: {$rows->count()}");
    }

    private function importReceivables(object $legacy): void
    {
        $count = 0;

        $legacy->table('other_receivables')->orderBy('id')->chunk(500, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $account = trim((string) $row->client_id);

                $batch[] = [
                    'id' => $row->id,
                    'consumer_id' => $this->accountMap[$account] ?? null,
                    'account_no' => $account,
                    'billing_ref' => LegacyValue::stringOrNull($row->transaction_id),
                    'amount' => LegacyValue::decimal($row->amount_r, 0),
                    'recorded_on' => $this->date($row->date_inserted, 'receivables.recorded_on'),
                    'exported' => LegacyValue::active($row->exportme),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('receivables')->insert($batch);
            $count += count($batch);
        });

        $this->info("Receivables imported: {$count}");
    }

    private function importDeferredCredits(object $legacy): void
    {
        $count = 0;

        $legacy->table('other_deffered_credits')->orderBy('id')->chunk(500, function ($rows) use (&$count) {
            $batch = [];

            foreach ($rows as $row) {
                $account = trim((string) $row->client_id);

                $batch[] = [
                    'id' => $row->id,
                    'consumer_id' => $this->accountMap[$account] ?? null,
                    'account_no' => $account,
                    'billing_ref' => LegacyValue::stringOrNull($row->transaction_id),
                    'amount' => LegacyValue::decimal($row->amount_r, 0),
                    'items' => LegacyValue::stringOrNull($row->items),
                    'credit_tag' => LegacyValue::stringOrNull($row->credit_tags),
                    'recorded_on' => $this->date($row->date_inserted, 'deferred_credits.recorded_on'),
                    'exported' => LegacyValue::active($row->exportme),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('deferred_credits')->insert($batch);
            $count += count($batch);
        });

        $this->info("Deferred credits imported: {$count}");
    }

    private function importRegistrationFees(object $legacy): void
    {
        $rows = $legacy->table('registration_fee')->orderBy('id')->get();

        foreach ($rows as $row) {
            DB::table('registration_fees')->insert([
                'id' => $row->id,
                'amount' => LegacyValue::decimal($row->reg_amount, 0),
                'recorded_on' => $this->date($row->date, 'registration_fees.recorded_on'),
                'name' => LegacyValue::stringOrNull($row->name),
                'is_active' => LegacyValue::active($row->isdelete),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Registration fees imported: {$rows->count()}");
    }

    private function importOtherBusinessIncome(object $legacy): void
    {
        $rows = $legacy->table('other_business_income')->orderBy('id')->get();

        foreach ($rows as $row) {
            $account = trim((string) $row->consumer_id);

            DB::table('other_business_incomes')->insert([
                'id' => $row->id,
                'consumer_id' => $this->accountMap[$account] ?? null,
                'account_no' => $account,
                'consumer_name' => LegacyValue::stringOrNull($row->consumer_name),
                'amount' => LegacyValue::decimal($row->payment_amount, 0),
                'is_active' => LegacyValue::active($row->isdelete),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Other business income imported: {$rows->count()}");
    }

    private function importArrears(object $legacy): void
    {
        $rows = $legacy->table('arrears')->orderBy('id')->get();

        foreach ($rows as $row) {
            $account = trim((string) $row->consumer_id);

            DB::table('arrears')->insert([
                'id' => $row->id,
                'consumer_id' => $this->accountMap[$account] ?? null,
                'account_no' => $account,
                'amount' => LegacyValue::decimal($row->arrears_amount, 0),
                'billing_ref' => LegacyValue::stringOrNull($row->transaction_id),
                'latest_read' => LegacyValue::stringOrNull($row->latest_read),
                'is_shown' => LegacyValue::stringOrNull($row->arr_show),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Arrears imported: {$rows->count()}");
    }

    private function importMeterReadings(object $legacy): void
    {
        $rows = $legacy->table('mawadi_reading')->orderBy('id')->get();

        foreach ($rows as $row) {
            $account = trim((string) $row->mawadi_consumer_id);

            DB::table('meter_readings')->insert([
                'id' => $row->id,
                'consumer_id' => $this->accountMap[$account] ?? null,
                'account_no' => $account,
                'read_date' => $this->date($row->mawadi_date_read, 'meter_readings.read_date'),
                'reading' => LegacyValue::decimal($row->mawadi_read),
                'is_active' => LegacyValue::active($row->isdelete),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Meter readings imported: {$rows->count()}");
    }

    private function importMobileAccounts(object $legacy): void
    {
        $rows = $legacy->table('mobile_account')->orderBy('id')->get();

        foreach ($rows as $row) {
            DB::table('mobile_accounts')->insert([
                'id' => $row->id,
                'mobile_id' => trim((string) $row->mobile_id),
                'name' => LegacyValue::stringOrNull($row->mobile_name),
                'username' => LegacyValue::stringOrNull($row->mobile_username),
                'password' => LegacyValue::stringOrNull($row->mobile_password)
                    ? Hash::make((string) $row->mobile_password)
                    : null,
                'is_active' => LegacyValue::active($row->isdelete),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("Mobile accounts imported: {$rows->count()}");
    }

    private function date(mixed $value, string $context): ?string
    {
        $parsed = LegacyDate::toDate($value);

        if ($parsed === null && ! LegacyDate::isBlank($value)) {
            $this->warnValue($context, (string) $value);
        }

        return $parsed;
    }

    private function dateTime(mixed $value, string $context): ?string
    {
        $parsed = LegacyDate::toDateTime($value);

        if ($parsed === null && ! LegacyDate::isBlank($value)) {
            $this->warnValue($context, (string) $value);
        }

        return $parsed;
    }

    private function warnValue(string $context, string $value): void
    {
        $this->warnings[$context] ??= ['count' => 0, 'samples' => []];
        $this->warnings[$context]['count']++;

        if (count($this->warnings[$context]['samples']) < 3) {
            $this->warnings[$context]['samples'][] = $value;
        }
    }

    private function reportWarnings(): void
    {
        if ($this->missingBillingRefs > 0) {
            $this->warn("Payments with no matching billing cycle: {$this->missingBillingRefs}");
        }

        if ($this->warnings === []) {
            $this->info('No legacy value warnings.');

            return;
        }

        $this->warn('Legacy value warnings (value could not be normalized):');

        foreach ($this->warnings as $context => $warning) {
            $this->line(sprintf(
                '  %-40s %4d  e.g. %s',
                $context,
                $warning['count'],
                implode(', ', $warning['samples']),
            ));
        }
    }

    private function verifyCounts(object $legacy): bool
    {
        $pairs = [
            'mawadi_consumer_info' => 'consumers',
            'mawadi_transaction' => 'billings',
            'cash_collection' => 'payments',
            'consume_rate' => 'tariffs',
            'matss' => 'materials',
            'mat_inventory' => 'material_stocks',
            'extra_materials_counter' => 'extra_material_counters',
            'other_receivables' => 'receivables',
            'other_deffered_credits' => 'deferred_credits',
            'registration_fee' => 'registration_fees',
            'other_business_income' => 'other_business_incomes',
            'arrears' => 'arrears',
            'mawadi_reading' => 'meter_readings',
            'member' => 'users',
            'mobile_account' => 'mobile_accounts',
        ];

        $ok = true;

        $this->newLine();
        $this->info('Row count verification:');

        foreach ($pairs as $legacyTable => $targetTable) {
            $legacyCount = (int) $legacy->table($legacyTable)->count();
            $targetCount = (int) DB::table($targetTable)->count();

            // Residential + commercial tariff tables share one target table.
            if ($targetTable === 'tariffs') {
                $legacyCount = (int) $legacy->table('consume_rate')->count()
                    + (int) $legacy->table('consume_rate_comercial')->count();
            }

            $matches = $legacyCount === $targetCount;
            $ok = $ok && $matches;

            $this->line(sprintf(
                '  %-28s legacy %6d  target %6d  %s',
                $targetTable,
                $legacyCount,
                $targetCount,
                $matches ? 'OK' : 'MISMATCH',
            ));
        }

        return $ok;
    }
}
