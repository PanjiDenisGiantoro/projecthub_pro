<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Menautkan pemasukan di Budget project ke invoice asalnya (satu invoice = satu entri). */
    public function up(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->unique()->after('project_id')
                ->constrained('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
    }
};
