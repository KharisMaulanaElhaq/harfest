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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('midtrans_redirect_url')->nullable()->after('expires_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path', 255)->nullable()->change();
            $table->string('midtrans_transaction_id', 64)->nullable()->unique()->after('proof_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('midtrans_redirect_url');
        });

        // proof_path tetap nullable karena pembayaran Midtrans yang sudah tersimpan tidak punya file bukti.
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['midtrans_transaction_id']);
            $table->dropColumn('midtrans_transaction_id');
        });
    }
};
