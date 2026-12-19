<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            $table->dateTime('sales_start_at')->nullable()->after('is_active');
            $table->dateTime('sales_end_at')->nullable()->after('sales_start_at');
            $table->foreignId('opens_after_ticket_type_id')
                ->nullable()
                ->after('sales_end_at')
                ->constrained('ticket_types')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opens_after_ticket_type_id');
            $table->dropColumn(['sales_start_at', 'sales_end_at']);
        });
    }
};
