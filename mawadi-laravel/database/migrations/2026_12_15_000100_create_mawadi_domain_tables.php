<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Legacy IDs are preserved wherever a single legacy source table exists so
     * that historical receipts, invoices and external references stay valid.
     */
    public function up(): void
    {
        Schema::create('consumers', function (Blueprint $table) {
            $table->id();
            $table->string('account_no', 50)->unique();
            $table->string('consumer_type', 20)->default('Residential')->index();
            $table->string('name', 120);
            $table->string('location', 200)->nullable();
            $table->string('contacts', 30)->nullable();
            $table->string('reader_id', 20)->nullable()->index();
            $table->string('meter_id', 30)->nullable();
            $table->boolean('is_registered')->default(false);
            $table->boolean('has_senior_discount')->default(false);
            $table->boolean('has_franchise_discount')->default(false);
            $table->string('payment_mode', 20)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('residential');
            $table->unsignedInteger('bracket')->nullable();
            $table->unsignedInteger('consume');
            $table->decimal('rate', 12, 2);
            $table->boolean('is_shown')->default(true);
            $table->timestamps();

            $table->unique(['type', 'consume']);
        });

        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 50)->nullable()->index();
            $table->string('zone', 10)->nullable();
            $table->unsignedTinyInteger('start_day')->nullable();
            $table->date('prev_reading_date')->nullable();
            $table->decimal('prev_reading', 12, 2)->nullable();
            $table->date('new_reading_date')->nullable();
            $table->decimal('new_reading', 12, 2)->nullable();
            $table->decimal('consume', 12, 2)->nullable();
            $table->decimal('rate', 12, 2)->nullable();
            $table->decimal('penalty', 12, 2)->default(0);
            $table->decimal('sc_discount', 12, 2)->nullable();
            $table->decimal('ft_discount', 12, 2)->nullable();
            $table->decimal('arrears', 12, 2)->default(0);
            $table->decimal('installment_balance', 12, 2)->default(0);
            $table->decimal('extra_materials', 12, 2)->nullable();
            $table->string('ar', 2)->nullable();
            $table->decimal('reg_or', 12, 2)->nullable();
            $table->decimal('reg_odc', 12, 2)->nullable();
            $table->string('status', 4)->default('Y')->index();
            $table->string('account_status', 10)->nullable()->index();
            $table->string('new_register', 12)->nullable();
            $table->date('due_date')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('print_datetime', 30)->nullable();
            $table->string('print_user', 30)->nullable();
            $table->date('print_cashier_date')->nullable();
            $table->string('print_cashier_user', 20)->nullable();
            $table->date('show_date')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 30)->nullable()->index();
            $table->string('client_name', 50)->nullable();
            $table->foreignId('billing_id')->nullable()->constrained('billings')->nullOnDelete();
            $table->string('material_name', 50)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('penalty', 12, 2)->nullable();
            $table->decimal('rate', 12, 2)->nullable();
            $table->decimal('installment_balance', 12, 2)->default(0);
            $table->decimal('arrears', 12, 2)->default(0);
            $table->decimal('sc_discount', 12, 2)->default(0);
            $table->decimal('ft_discount', 12, 2)->default(0);
            $table->decimal('extra_materials', 12, 2)->default(0);
            $table->string('payment_status', 10)->nullable();
            $table->string('billing_month', 10)->nullable();
            $table->date('paid_on')->nullable()->index();
            $table->boolean('exported')->default(true);
            $table->dateTime('paid_at')->nullable();
            $table->string('collected_by', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable();
            $table->string('name', 50);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_shown')->default(true);
            $table->timestamps();
        });

        Schema::create('material_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('material_name', 50);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->date('recorded_on')->nullable();
            $table->boolean('exported')->default(true);
            $table->timestamps();
        });

        Schema::create('extra_material_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 20)->nullable()->index();
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedInteger('count')->default(0);
            $table->boolean('is_shown')->default(true);
            $table->timestamps();
        });

        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 30)->nullable()->index();
            $table->string('billing_ref', 20)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('recorded_on')->nullable();
            $table->boolean('exported')->default(true);
            $table->timestamps();
        });

        Schema::create('deferred_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 30)->nullable()->index();
            $table->string('billing_ref', 20)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('items', 50)->nullable();
            $table->string('credit_tag', 20)->nullable();
            $table->date('recorded_on')->nullable();
            $table->boolean('exported')->default(true);
            $table->timestamps();
        });

        Schema::create('registration_fees', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('recorded_on')->nullable();
            $table->string('name', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('other_business_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 20)->nullable()->index();
            $table->string('consumer_name', 20)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('arrears', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 20)->nullable()->index();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('billing_ref', 10)->nullable();
            $table->string('latest_read', 20)->nullable();
            $table->string('is_shown', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_id')->nullable()->constrained('consumers')->nullOnDelete();
            $table->string('account_no', 50)->nullable()->index();
            $table->date('read_date')->nullable();
            $table->decimal('reading', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mobile_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('mobile_id', 50)->unique();
            $table->string('name', 50)->nullable();
            $table->string('username', 50)->nullable()->index();
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mobile_accounts');
        Schema::dropIfExists('meter_readings');
        Schema::dropIfExists('arrears');
        Schema::dropIfExists('other_business_incomes');
        Schema::dropIfExists('registration_fees');
        Schema::dropIfExists('deferred_credits');
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('extra_material_counters');
        Schema::dropIfExists('material_stocks');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('billings');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('consumers');
    }
};
