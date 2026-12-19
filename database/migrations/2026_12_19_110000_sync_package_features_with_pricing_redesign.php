<?php

use App\Support\PricingCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Samakan isi paket di DB dengan redesign halaman pricing (/daftar & /billing/renew).
 *
 * - package_features tiap paket diganti dengan PricingCatalog::features() (baris kuota user/project/storage
 *   tetap ada untuk landing page; di /daftar & billing kuota tampil sebagai chip, sisanya sebagai daftar fitur).
 * - Kolom tampilan ikut disamakan: tagline Basic, platform (Web, iOS & Android), support_label.
 * - Paket lama 'team' dinonaktifkan supaya tidak muncul sebagai kartu ke-5.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (PricingCatalog::features() as $slug => $labels) {
            $packageId = DB::table('packages')->where('slug', $slug)->value('id');
            if (! $packageId) {
                continue;
            }

            DB::table('package_features')->where('package_id', $packageId)->delete();
            DB::table('package_features')->insert(collect($labels)->values()->map(fn ($label, $i) => [
                'package_id' => $packageId,
                'label'      => $label,
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        }

        $columns = [
            'free'     => ['tagline' => 'Untuk tim 1–8 orang.', 'has_android' => true, 'has_ios' => true],
            'starter'  => ['has_android' => true, 'has_ios' => true, 'support_label' => 'Support jam kerja'],
            'business' => ['support_label' => 'Priority support'],
            'pro'      => ['support_label' => 'Dedicated support + SLA'],
            'custom'   => ['support_label' => 'Dedicated support + SLA'],
        ];
        foreach ($columns as $slug => $values) {
            DB::table('packages')->where('slug', $slug)->update($values + ['updated_at' => $now]);
        }

        DB::table('packages')->where('slug', 'team')->update(['is_active' => false, 'updated_at' => $now]);
    }

    public function down(): void
    {
        // Tidak dikembalikan: isi fitur bisa diubah lagi dari menu Paket di superadmin.
    }
};
