<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bukti transaksi (struk, nota, dll.) — opsional, satu file per entri, disimpan di disk privat. */
    public function up(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('reference');
            $table->string('attachment_name')->nullable()->after('attachment_path');
            $table->unsignedBigInteger('attachment_size')->nullable()->after('attachment_name');
        });
    }

    public function down(): void
    {
        Schema::table('budget_entries', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_name', 'attachment_size']);
        });
    }
};
