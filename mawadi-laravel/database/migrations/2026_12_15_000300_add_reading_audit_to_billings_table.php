<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->string('reading_entered_by', 30)->nullable()->after('status');
            $table->timestamp('reading_entered_at')->nullable()->after('reading_entered_by');
            $table->string('billed_by', 30)->nullable()->after('reading_entered_at');
            $table->timestamp('billed_at')->nullable()->after('billed_by');

            $table->index(['consumer_id', 'status']);
            $table->index(['status', 'zone']);
            $table->index(['status', 'new_reading_date']);
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropIndex(['consumer_id', 'status']);
            $table->dropIndex(['status', 'zone']);
            $table->dropIndex(['status', 'new_reading_date']);

            $table->dropColumn([
                'reading_entered_by',
                'reading_entered_at',
                'billed_by',
                'billed_at',
            ]);
        });
    }
};
