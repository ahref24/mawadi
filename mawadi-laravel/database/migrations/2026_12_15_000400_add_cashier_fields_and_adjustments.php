<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3 cashier support: receipt grouping/tender details on payments and
     * an audit trail for administrator billing adjustments.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_no', 30)->nullable()->index()->after('id');
            $table->decimal('tendered_amount', 12, 2)->nullable()->after('amount');
            $table->decimal('change_amount', 12, 2)->nullable()->after('tendered_amount');
            $table->string('payment_method', 20)->nullable()->after('change_amount');
        });

        Schema::create('billing_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->nullable()->constrained('billings')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username', 30)->nullable();
            $table->text('reason');
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->timestamps();

            $table->index('billing_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing_adjustments');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['receipt_no', 'tendered_amount', 'change_amount', 'payment_method']);
        });
    }
};
