<?php

namespace App\Support;

/**
 * Isi paket harga FLOVIG PRICE (per user): Basic, Starter, Business, Pro, Enterprise.
 * Paket 'team' sudah dihapus (dinonaktifkan di DB, rentang usernya digabung ke Starter). Dipakai migration 2026_10_14_100000 dan PackageSeeder.
 */
class PricingCatalog
{
    /** Data paket tier per slug (kolom tabel packages). */
    public static function tiers(): array
    {
        $common = ['price_period' => '/ user / bulan', 'duration_days' => 30, 'cta_type' => 'register'];

        return [
            'free' => [
                'name' => 'Basic', 'tagline' => 'Mulai gratis hingga 8 user.',
                'description' => 'Untuk tim kecil yang baru mulai menjajal Flovig.',
                'price' => 0, 'price_yearly' => 0, 'price_display' => 'Gratis', 'price_period' => '14 hari',
                'duration_days' => 14, 'min_users' => 1, 'max_users' => 8, 'max_workspaces' => 1, 'max_projects' => 1,
                'storage_label' => '100 MB', 'has_android' => false, 'has_ios' => false, 'support_label' => 'Help Center',
                'cta_label' => 'Mulai Gratis', 'cta_type' => 'register', 'is_popular' => false, 'sort_order' => 1,
            ],
            'starter' => $common + [
                'name' => 'Starter', 'tagline' => 'Untuk tim 9–49 orang.',
                'description' => 'Untuk tim kecil yang mulai butuh kolaborasi lebih rapi.',
                'price' => 29900, 'price_yearly' => 20900, 'price_display' => null,
                'min_users' => 9, 'max_users' => 49, 'max_workspaces' => 3, 'max_projects' => 3,
                'storage_label' => '2 GB', 'has_android' => true, 'has_ios' => false, 'support_label' => 'Business Hours',
                'cta_label' => 'Pilih Starter', 'is_popular' => false, 'sort_order' => 2,
            ],
            'business' => $common + [
                'name' => 'Business', 'tagline' => 'Untuk tim 50–99 orang.',
                'description' => 'Untuk tim menengah dengan banyak project.',
                'price' => 24900, 'price_yearly' => 17400, 'price_display' => null,
                'min_users' => 50, 'max_users' => 99, 'max_workspaces' => 10, 'max_projects' => 10,
                'storage_label' => '10 GB', 'has_android' => true, 'has_ios' => true, 'support_label' => 'Priority + SLA',
                'cta_label' => 'Pilih Business', 'is_popular' => false, 'sort_order' => 4,
            ],
            'pro' => $common + [
                'name' => 'Pro', 'tagline' => 'Untuk tim 100–199 orang.',
                'description' => 'Untuk organisasi besar yang sedang berkembang.',
                'price' => 20900, 'price_yearly' => 15300, 'price_display' => null,
                'min_users' => 100, 'max_users' => 199, 'max_workspaces' => null, 'max_projects' => null,
                'storage_label' => '15 GB', 'has_android' => true, 'has_ios' => true, 'support_label' => 'Dedicated Support',
                'cta_label' => 'Pilih Pro', 'is_popular' => false, 'sort_order' => 5,
            ],
            'enterprise' => [
                'name' => 'Enterprise', 'tagline' => 'Untuk organisasi 200+ orang.',
                'description' => 'Untuk organisasi besar dengan kebutuhan kustom.',
                'price' => null, 'price_yearly' => null, 'price_display' => 'Custom', 'price_period' => 'Hubungi sales',
                'duration_days' => null, 'min_users' => 200, 'max_users' => null, 'max_workspaces' => null, 'max_projects' => null,
                'storage_label' => 'Custom', 'has_android' => true, 'has_ios' => true, 'support_label' => 'Dedicated Support + SLA',
                'cta_label' => 'Hubungi Sales', 'cta_type' => 'contact', 'is_popular' => false, 'sort_order' => 6,
            ],
        ];
    }

    /**
     * Isi tabel package_features per paket (urutan = sort_order). Baris kuota (user/project/storage) dipakai landing page;
     * di /daftar & /billing/renew kuota tampil sebagai chip dari kolom paket, sisanya jadi daftar fitur.
     * Enterprise: seluruh barisnya tampil sebagai ringkasan di banner "Hubungi Sales".
     */
    public static function features(): array
    {
        $all = ['Web, iOS & Android', 'AI', 'Unlimited task, sprint & milestone', 'Semua fitur Flovig'];

        return [
            'free'       => ['Hingga 8 user', '1 project', 'Storage 100 MB', 'Coba gratis 14 hari', ...$all],
            'starter'    => ['9–49 user', '3 project', 'Storage 2 GB', ...$all, 'Support jam kerja'],
            'business'   => ['50–99 user', '10 project', 'Storage 10 GB', ...$all, 'Priority support'],
            'pro'        => ['100–199 user', 'Project unlimited', 'Storage 15 GB', ...$all, 'Dedicated support + SLA'],
            'enterprise' => ['User 200+', 'Project unlimited', 'Storage custom', 'Dedicated support + SLA'],
            'custom'     => [...$all, 'Dedicated support + SLA'],
        ];
    }
}
