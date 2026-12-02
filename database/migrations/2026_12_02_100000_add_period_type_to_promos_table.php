<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis periode promo:
 * - date  : berlaku untuk semua dalam rentang start_date–end_date (perilaku lama).
 * - usage : "masa promo" — tiap perusahaan dapat potongan selama duration_value duration_unit
 *           sejak pertama kali membayar dengan promo ini. start_date–end_date = masa promo
 *           boleh mulai dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->string('period_type', 10)->default('date')->after('discount_value');
            $table->unsignedSmallInteger('duration_value')->nullable()->after('period_type');
            $table->string('duration_unit', 10)->nullable()->after('duration_value'); // day | month
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn(['period_type', 'duration_value', 'duration_unit']);
        });
    }
};
