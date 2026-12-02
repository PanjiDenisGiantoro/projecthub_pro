<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paket Custom (/daftar): calon pelanggan mengatur sendiri user, storage & project.
 * - Baris template slug "custom" (type=custom) menyimpan tarif: harga per user (price/price_yearly),
 *   storage & project yang sudah termasuk (storage_label/max_projects) dan tarif tambahan (custom_pricing).
 * - Saat daftar, dibuat paket tier privat milik perusahaan itu (company_id) dengan kuota pilihan
 *   + addon_monthly/addon_yearly (biaya tambahan storage & project per bulan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('type')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('addon_monthly')->default(0)->after('price_yearly');
            $table->unsignedInteger('addon_yearly')->nullable()->after('addon_monthly');
            $table->json('custom_pricing')->nullable()->after('addon_yearly');
        });

        $pro = DB::table('packages')->where('slug', 'pro')->first();

        DB::table('packages')->insert([
            'slug'           => 'custom',
            'type'           => 'custom',
            'name'           => 'Custom',
            'tagline'        => 'Atur sendiri user, storage & project.',
            'description'    => 'Paket custom: jumlah user, storage dan project sesuai kebutuhan.',
            'price'          => $pro->price ?? 20900,
            'price_yearly'   => $pro->price_yearly ?? 15300,
            'duration_days'  => 30,
            'min_users'      => ($pro->max_users ?? 199) + 1,
            'max_users'      => 1000,
            'max_workspaces' => null,
            'max_projects'   => 50,
            'storage_label'  => '15 GB',
            'has_android'    => true,
            'has_ios'        => true,
            'support_label'  => 'Dedicated support',
            'custom_pricing' => json_encode(['per_gb' => 1500, 'per_project' => 5000, 'unlimited_projects' => 250000, 'max_storage_gb' => 1024, 'max_projects' => 200]),
            'is_active'      => true,
            'is_popular'     => false,
            'cta_label'      => 'Pilih Custom',
            'cta_type'       => 'register',
            'sort_order'     => 900,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('packages')->where('slug', 'custom')->delete();
        DB::table('packages')->whereNotNull('company_id')->delete();

        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['addon_monthly', 'addon_yearly', 'custom_pricing']);
        });
    }
};
