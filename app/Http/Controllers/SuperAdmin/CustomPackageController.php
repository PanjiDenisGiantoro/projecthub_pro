<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\SubscriptionOrder;
use Illuminate\Http\Request;

/**
 * Superadmin → Paket Custom: tarif paket Custom di /daftar (harga per user, storage & project yang
 * termasuk, tarif tambahan) + daftar perusahaan yang memakai paket custom.
 * Tarif baru berlaku untuk pendaftaran berikutnya; paket perusahaan yang sudah ada tidak berubah.
 */
class CustomPackageController extends Controller
{
    public function index()
    {
        $template = Package::customTemplate();
        abort_unless($template, 404, 'Template paket Custom belum ada (jalankan migrasi).');

        $companyPackages = Package::tiers()->whereNotNull('company_id')
            ->with('company:id,name')->withCount('users')
            ->orderByDesc('users_count')->latest('updated_at')->get();

        $lastOrders = SubscriptionOrder::whereIn('package_id', $companyPackages->pluck('id'))
            ->where('status', 'paid')->latest('paid_at')->get()->unique('package_id')->keyBy('package_id');

        return view('superadmin.custom-package', compact('template', 'companyPackages', 'lastOrders'));
    }

    public function update(Request $request)
    {
        $template = Package::customTemplate();
        abort_unless($template, 404);

        $data = $request->validate([
            'price'              => 'required|integer|min:1',
            'price_yearly'       => 'nullable|integer|min:1|lte:price',
            'min_users'          => 'required|integer|min:1',
            'max_users'          => 'required|integer|gt:min_users',
            'included_gb'        => 'required|integer|min:1',
            'max_storage_gb'     => 'required|integer|gt:included_gb',
            'included_projects'  => 'required|integer|min:1',
            'max_projects'       => 'required|integer|gte:included_projects',
            'per_gb'             => 'required|integer|min:0',
            'per_project'        => 'required|integer|min:0',
            'unlimited_projects' => 'required|integer|min:0',
        ], [], [
            'price' => 'harga per user (bulanan)', 'price_yearly' => 'harga per user (tahunan)',
            'min_users' => 'minimal user', 'max_users' => 'maksimal user',
            'included_gb' => 'storage termasuk', 'max_storage_gb' => 'storage maksimal',
            'included_projects' => 'project termasuk', 'max_projects' => 'project maksimal',
            'per_gb' => 'tarif per GB', 'per_project' => 'tarif per project', 'unlimited_projects' => 'tarif project unlimited',
        ]);

        $template->update([
            'price'          => $data['price'],
            'price_yearly'   => $data['price_yearly'] ?? null,
            'min_users'      => $data['min_users'],
            'max_users'      => $data['max_users'],
            'storage_label'  => Package::gbLabel($data['included_gb']),
            'max_projects'   => $data['included_projects'],
            'is_active'      => $request->boolean('is_active'),
            'custom_pricing' => [
                'per_gb'             => $data['per_gb'],
                'per_project'        => $data['per_project'],
                'unlimited_projects' => $data['unlimited_projects'],
                'max_storage_gb'     => $data['max_storage_gb'],
                'max_projects'       => $data['max_projects'],
            ],
        ]);

        return back()->with('success', 'Tarif paket Custom disimpan. Berlaku untuk pendaftaran berikutnya.');
    }
}
