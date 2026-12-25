<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Label untuk sekelompok transaksi yang disimpan bersamaan; batch_id mengikat kelompoknya. */
    public function up(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->uuid('batch_id')->nullable()->index()->after('invoice_id');
            $table->string('label', 100)->nullable()->after('batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->dropColumn(['batch_id', 'label']);
        });
    }
};
