<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Concerns\HasPerPage;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\OrganizationUnit;
use App\Models\Package;
use App\Models\Project;
use App\Models\StructuralLevel;
use App\Models\User;
use App\Support\PlanLimits;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class SuperAdminController extends Controller
{
    use HasPerPage;

    public function dashboard(Request $request)
    {
        $stats = [
            'total_companies' => Company::count(),
            'total_users'     => User::where('is_super_admin', false)->count(),
            'total_projects'  => Project::count(),
            'new_this_month'  => Company::whereMonth('created_at', now()->month)
                                        ->whereYear('created_at', now()->year)
                                        ->count(),
        ];

        $companies = Company::withCount(['rootOrganizationUnits'])
            ->with(['organizationUnits.users' => fn($q) => $q->limit(1)])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('superadmin.dashboard', compact('stats', 'companies'));
    }

    public function companies(Request $request)
    {
        $companies = Company::withCount(['rootOrganizationUnits'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        // Kuota & pemakaian storage tiap perusahaan di halaman ini
        $storage = $companies->getCollection()->mapWithKeys(fn ($c) => [$c->id => PlanLimits::forCompany($c->id)]);

        return view('superadmin.companies', compact('companies', 'storage'));
    }

    /** GET /superadmin/companies/{company}/storage — rincian pemakaian storage per menu (modal monitoring). */
    public function companyStorage(Company $company)
    {
        $limits    = PlanLimits::forCompany($company->id);
        $breakdown = $limits->storageBreakdown();
        $used      = array_sum($breakdown);
        $max       = $limits->maxStorageBytes();

        return response()->json([
            'company'   => $company->name,
            'plan'      => $limits->plan() ? $limits->planName() : 'Internal (tanpa batas)',
            'used'      => PlanLimits::humanBytes($used),
            'limit'     => $limits->storageLimitLabel(),
            'remaining' => $max === null ? null : PlanLimits::humanBytes(max(0, $max - $used)),
            'percent'   => $max ? min(100, round($used / $max * 100, 1)) : null,
            'users'     => $limits->userCount() . ' / ' . \App\Models\Package::limitDisplay($limits->maxUsers()),
            'projects'  => $limits->projectCount() . ' / ' . \App\Models\Package::limitDisplay($limits->maxProjects()),
            'items'     => collect($breakdown)->sortDesc()->map(fn ($bytes, $label) => [
                'label'   => $label,
                'size'    => PlanLimits::humanBytes($bytes),
                'percent' => $used ? round($bytes / $used * 100, 1) : 0,
            ])->values(),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::with(['organizationUnit.company', 'company', 'additionalCompanies'])
            ->where('is_super_admin', false)
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%")))
            ->when($request->company_id, fn ($q) => $q->where('company_id', $request->company_id))
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $companies = Company::orderBy('name')->get();

        return view('superadmin.users', compact('users', 'companies'));
    }

    /**
     * Atur company tambahan (di luar company utama) yang boleh diakses seorang
     * user non-superadmin, mis. supaya bisa mengelola Organization Units milik
     * beberapa company sekaligus.
     */
    public function updateUserCompanies(Request $request, User $user)
    {
        $request->validate([
            'companies'   => 'array',
            'companies.*' => 'exists:companies,id',
        ]);

        $additional = array_diff($request->input('companies', []), [$user->company_id]);
        $user->additionalCompanies()->sync($additional);

        return back()->with('success', "Akses company untuk {$user->name} berhasil diperbarui.");
    }

    /**
     * Ganti password seorang user dari halaman superadmin. Hash password lama
     * disimpan di kolom previous_password agar bisa dikembalikan lewat
     * restoreUserPassword() bila penggantian ini keliru / hanya sementara.
     */
    public function updateUserPassword(Request $request, User $user)
    {
        if ($user->is_super_admin) {
            return back()->withErrors(['new_password' => 'Password super admin tidak bisa diubah dari sini.']);
        }

        $request->validate([
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        // Simpan hash saat ini (raw) sebagai cadangan, lalu set password baru.
        $user->previous_password   = $user->password;
        $user->password            = $request->new_password; // auto-hash via cast 'hashed'
        $user->password_changed_at = now();
        $user->save();

        return back()->with('success', "Password {$user->name} berhasil diganti. Password lama disimpan dan bisa dikembalikan.");
    }

    /**
     * Kembalikan ke password sebelumnya dengan menukar (swap) hash saat ini
     * dengan hash di previous_password. Karena di-swap, aksi ini bisa dipakai
     * bolak-balik untuk berpindah antara password baru dan lama.
     */
    public function restoreUserPassword(User $user)
    {
        if (empty($user->previous_password)) {
            return back()->withErrors(['new_password' => 'Tidak ada password lama yang tersimpan untuk user ini.']);
        }

        // Tukar hash secara mentah lewat query builder supaya cast 'hashed'
        // tidak meng-hash ulang hash yang sudah jadi.
        DB::table('users')->where('id', $user->id)->update([
            'password'            => $user->previous_password,
            'previous_password'   => $user->password,
            'password_changed_at' => now(),
            'updated_at'          => now(),
        ]);

        return back()->with('success', "Password {$user->name} dikembalikan ke versi sebelumnya.");
    }

    public function toggleCompany(Company $company)
    {
        $company->update(['is_active' => !$company->is_active]);

        return back()->with('success', 'Status perusahaan diperbarui.');
    }

    /**
     * Hapus permanen perusahaan beserta seluruh user & data terkait (project, absensi,
     * payroll, dst). Dipakai superadmin untuk bersih-bersih data hasil tes register.
     * Urutan hapus penting: projects dulu (invoices.client_id tidak cascade dari user,
     * tapi cascade dari project), baru users, baru company (cascade ke organization_units).
     */
    public function destroyCompany(Request $request, Company $company)
    {
        $request->validate(['confirm_name' => 'required|string']);

        if (trim($request->confirm_name) !== $company->name) {
            return back()->withErrors(['confirm_name' => 'Nama perusahaan tidak cocok.']);
        }

        DB::transaction(function () use ($company) {
            Project::where('company_id', $company->id)->delete();
            User::where('company_id', $company->id)->delete();
            StructuralLevel::where('company_id', $company->id)->delete();
            $company->delete();
        });

        return redirect()->route('superadmin.companies')
            ->with('success', "Perusahaan {$company->name} beserta seluruh datanya berhasil dihapus.");
    }

    public function storeRegisteredUser(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => ['required', 'string', Password::defaults()],
            'company_name' => 'required|string|max:255',
            'packages'     => 'required|array|min:1',
            'packages.*'   => 'exists:packages,slug',
            'type'         => 'required|in:lifetime,expiry',
            'active_until' => 'required_if:type,expiry|nullable|date|after:today',
        ], [
            'email.unique'      => 'Email ini sudah terdaftar.',
            'packages.required' => 'Pilih minimal satu paket.',
        ]);

        DB::transaction(function () use ($request) {
            $company = Company::create([
                'name'      => $request->company_name,
                'code'      => Company::uniqueCodeFor($request->company_name),
                'is_active' => true,
            ]);

            $rootUnit = OrganizationUnit::create([
                'company_id' => $company->id,
                'name'       => 'Kantor Pusat',
                'is_active'  => true,
                ...OrganizationUnit::nextCodeForParent(null, $company->id),
            ]);

            $user = User::create([
                'name'                 => $request->name,
                'email'                => $request->email,
                'password'             => $request->password,
                'company_id'           => $company->id,
                'organization_unit_id' => $rootUnit->id,
                'is_active'            => true,
                'is_registered'        => true,
                'email_verified_at'    => now(), // dibuat superadmin, kredensial disampaikan langsung
                'timezone'             => 'Asia/Jakarta',
                'active_until'         => $request->type === 'lifetime' ? null : $request->active_until,
            ]);

            $pkgIds = Package::whereIn('slug', $request->packages)->pluck('id');
            $user->packages()->sync($pkgIds);

            Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
            $user->assignRole('admin');
        });

        return back()->with('success', "Pelanggan {$request->name} berhasil ditambahkan.");
    }

    public function registeredUsers(Request $request)
    {
        $filter = $request->query('filter', 'all');

        $query = User::with(['organizationUnit.company', 'packages'])
            ->where('is_registered', true)
            ->latest();

        if ($filter === 'lifetime') {
            $query->whereNull('active_until');
        } elseif ($filter === 'expiring') {
            $query->whereNotNull('active_until')->where('active_until', '>', now());
        } elseif ($filter === 'expired') {
            $query->whereNotNull('active_until')->where('active_until', '<=', now());
        }

        $users = $query->paginate($this->perPage($request))->withQueryString();

        $counts = [
            'all'      => User::where('is_registered', true)->count(),
            'lifetime' => User::where('is_registered', true)->whereNull('active_until')->count(),
            'expiring' => User::where('is_registered', true)->whereNotNull('active_until')->where('active_until', '>', now())->count(),
            'expired'  => User::where('is_registered', true)->whereNotNull('active_until')->where('active_until', '<=', now())->count(),
        ];

        $packages = Package::active()->whereNull('company_id')->where('type', '!=', 'custom')->get();

        return view('superadmin.registered-users', compact('users', 'filter', 'counts', 'packages'));
    }

    public function updateLifetime(Request $request, User $user)
    {
        $moduleSlugs = Package::where('type', 'module')->pluck('slug')->all();

        $request->validate([
            'type'         => 'required|in:lifetime,expiry',
            'active_until' => 'required_if:type,expiry|nullable|date|after:today',
            'modules'      => 'required|array|min:1',
            'modules.*'    => Rule::in($moduleSlugs),
        ], [
            'modules.required' => 'Pilih minimal satu modul (HRIS / Task Management).',
        ]);

        $activeUntil = $request->type === 'lifetime' ? null : $request->active_until;

        $user->update(['active_until' => $activeUntil]);

        // Modul (HRIS / Task Management) berlaku untuk semua user di perusahaan pelanggan
        // (kecuali client), sama seperti user baru yang otomatis ikut package company-nya.
        // Package tier (Free/Basic/...) tidak disentuh.
        $moduleIds   = Package::where('type', 'module')->pluck('id');
        $selectedIds = Package::where('type', 'module')->whereIn('slug', $request->modules)->pluck('id');
        $members = $user->company_id
            ? User::where('company_id', $user->company_id)->whereDoesntHave('roles', fn ($q) => $q->where('name', 'client'))->get()
            : collect([$user]);
        foreach ($members as $member) {
            $member->packages()->detach($moduleIds->diff($selectedIds)->all());
            $member->packages()->syncWithoutDetaching($selectedIds->all());
        }

        $msg = $request->type === 'lifetime'
            ? "Masa aktif {$user->name} diset ke Lifetime."
            : "Masa aktif {$user->name} diset hingga " . \Carbon\Carbon::parse($request->active_until)->format('d M Y') . '.';
        $msg .= ' Modul ' . Package::whereIn('id', $selectedIds)->pluck('name')->implode(' + ')
            . " diterapkan ke {$members->count()} user di perusahaannya.";

        return back()->with('success', $msg);
    }

    public function packages()
    {
        // Paket custom privat per perusahaan & template Custom diatur di Superadmin → Paket Custom.
        $packages = Package::withCount('users')->with('features')
            ->whereNull('company_id')->where('type', '!=', 'custom')
            ->orderBy('type')->orderBy('sort_order')->orderBy('name')
            ->get();

        return view('superadmin.packages', compact('packages'));
    }

    private function packageValidationRules(?Package $package = null): array
    {
        return [
            'type'            => 'required|in:tier,module',
            'slug'            => ['required', 'alpha_dash', 'max:50', Rule::unique('packages', 'slug')->ignore($package)],
            'name'            => 'required|string|max:255',
            'description'     => 'nullable|string',
            'tagline'         => 'nullable|string|max:255',
            'is_custom_price' => 'sometimes|boolean',
            'price'           => 'nullable|integer|min:0',
            'price_display'   => 'nullable|string|max:50',
            'price_period'    => 'nullable|string|max:100',
            'duration_days'   => 'nullable|integer|min:1',
            'is_custom_users' => 'sometimes|boolean',
            'max_users'       => 'nullable|integer|min:0',
            'price_yearly'    => 'nullable|integer|min:0',
            'min_users'       => 'nullable|integer|min:1',
            'max_workspaces'  => 'nullable|integer|min:0',
            'max_projects'    => 'nullable|integer|min:0',
            'storage_label'   => 'nullable|string|max:30',
            'support_label'   => 'nullable|string|max:255',
            'has_android'     => 'sometimes|boolean',
            'has_ios'         => 'sometimes|boolean',
            'is_active'       => 'sometimes|boolean',
            'is_popular'      => 'sometimes|boolean',
            'cta_label'       => 'nullable|string|max:100',
            'cta_type'        => 'required|in:register,contact',
            'sort_order'      => 'nullable|integer|min:0',
            'icon'            => 'nullable|string|max:30',
            'color'           => 'nullable|string|max:20',
            'fitur_text'      => 'nullable|string|max:255',
            'hris_feature'    => 'nullable|string|max:255',
            'features'        => 'nullable|array',
            'features.*'      => 'required|string|max:255',
        ];
    }

    /**
     * "Custom" (mis. paket Enterprise) ditandai dengan price = null, bukan 0 —
     * checkbox is_custom_price di form yang memaksa ini, angka di field price
     * diabaikan kalau dicentang.
     */
    private function packageDataFromRequest(Request $request): array
    {
        $data = $request->only([
            'type', 'slug', 'name', 'description', 'tagline',
            'price_display', 'price_period', 'duration_days',
            'cta_label', 'cta_type', 'sort_order',
            'icon', 'color', 'fitur_text', 'hris_feature',
            'min_users', 'max_workspaces', 'max_projects', 'storage_label', 'support_label',
        ]);

        $data['price']       = $request->boolean('is_custom_price') ? null : $request->input('price', 0);
        $data['max_users']   = $request->boolean('is_custom_users') ? null : $request->input('max_users', 0);
        $data['price_yearly'] = $request->boolean('is_custom_price') ? null : $request->input('price_yearly');
        $data['has_android']  = $request->boolean('has_android');
        $data['has_ios']      = $request->boolean('has_ios');
        $data['is_active']   = $request->boolean('is_active');
        $data['is_popular']  = $request->boolean('is_popular');
        $data['sort_order']  = $data['sort_order'] ?? 0;

        return $data;
    }

    private function syncPackageFeatures(Package $package, array $labels): void
    {
        $package->features()->delete();
        foreach (array_values($labels) as $i => $label) {
            $package->features()->create(['label' => $label, 'sort_order' => $i]);
        }
    }

    public function storePackage(Request $request)
    {
        $request->validate($this->packageValidationRules());

        $package = Package::create($this->packageDataFromRequest($request));
        $this->syncPackageFeatures($package, $request->input('features', []));

        return back()->with('success', "Paket {$package->name} berhasil dibuat.");
    }

    public function updatePackage(Request $request, Package $package)
    {
        $request->validate($this->packageValidationRules($package));

        $package->update($this->packageDataFromRequest($request));
        $this->syncPackageFeatures($package, $request->input('features', []));

        return back()->with('success', "Paket {$package->name} berhasil diperbarui.");
    }

    public function togglePackage(Package $package)
    {
        $package->update(['is_active' => !$package->is_active]);

        return back()->with('success', 'Status paket diperbarui.');
    }

    public function destroyPackage(Package $package)
    {
        if ($package->users()->exists()) {
            return back()->with('error', "Paket {$package->name} masih dipakai oleh pelanggan, tidak bisa dihapus. Nonaktifkan saja.");
        }

        $package->delete();

        return back()->with('success', "Paket {$package->name} berhasil dihapus.");
    }
}
