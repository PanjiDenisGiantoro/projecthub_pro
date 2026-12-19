<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\AccountCredentialsMail;
use App\Models\Company;
use App\Models\LeaveType;
use App\Models\OrganizationUnit;
use App\Models\OvertimeRule;
use App\Models\Package;
use App\Models\PpnRate;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

class RegisterWebController extends Controller
{
    public function show(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $tiers = Package::tiers()->active()->orderBy('sort_order')->with('features')->get();

        return view('auth.register', [
            'prefillName'  => $request->query('name'),
            'prefillEmail' => $request->query('email'),
            'prefillPlan'  => $request->query('plan', 'free'),
            'tiers'        => $tiers,
            'modules'      => $this->selectableModules(),
            'ppnRate'      => PpnRate::activeOn(),
            'tierData'     => $tiers->where('cta_type', 'register')->mapWithKeys(fn (Package $t) => [$t->slug => [
                'name'         => $t->name,
                'price'        => (int) $t->price,
                'price_yearly' => $t->pricePerUser('yearly'),
                'min'          => $t->min_users ?? 1,
                'max'          => $t->max_users,
            ]]),
            // Saat daftar belum ada perusahaan → hanya promo untuk semua perusahaan.
            // Promo ber-kode tidak ikut; dicek lewat checkPromo() saat kodenya diketik.
            'promoData'    => Promo::applicable()->whereNull('company_id')->whereNull('code')->get()
                ->map(fn (Promo $p) => $this->promoJson($p))->values(),
            'customTemplate' => $custom = $this->customTemplate(),
            'customData'   => $custom?->customClientData(),
        ]);
    }

    /** Template paket Custom kalau aktif & berharga. */
    private function customTemplate(): ?Package
    {
        return Package::activeCustomTemplate();
    }

    /** GET /daftar/cek-promo?code= — validasi kode promo yang diketik di halaman daftar. */
    public function checkPromo(Request $request)
    {
        [$promo, $error] = Promo::checkCode((string) $request->query('code'));

        return $promo
            ? response()->json(['ok' => true, 'promo' => $this->promoJson($promo)])
            : response()->json(['ok' => false, 'message' => $error], 422);
    }

    private function promoJson(Promo $p): array
    {
        return [
            'name'     => $p->name,
            'code'     => $p->code,
            'type'     => $p->discount_type,
            'value'    => $p->discount_value,
            'label'    => $p->valueLabel(),
            'duration' => $p->durationLabel(),
        ];
    }

    /**
     * Modul yang boleh dipilih sendiri saat daftar: package type=module yang aktif dan
     * "Aksi Tombol"-nya = daftar (Superadmin → Paket). Modul ber-aksi "Hubungi sales"
     * (mis. HRIS) hanya bisa ditambahkan superadmin lewat Pelanggan → Set Langganan.
     */
    private function selectableModules()
    {
        return Package::where('type', 'module')->active()->where('cta_type', 'register')
            ->orderBy('sort_order')->orderBy('id', 'desc')->get();
    }

    public function store(Request $request)
    {
        $selectableTiers = Package::tiers()->active()->where('cta_type', 'register')->get();
        $selectablePlans = $selectableTiers->pluck('slug');
        $customTemplate  = $this->customTemplate();
        if ($customTemplate) {
            $selectablePlans->push('custom');
        }
        $isCustom = $request->input('plan') === 'custom' && $customTemplate;
        $selectableModules = $this->selectableModules()->pluck('slug');

        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'company_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                // Nama perusahaan dikunci unik (abaikan huruf besar/kecil & spasi di ujung).
                if (Company::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($value))])->exists()) {
                    $fail('Nama perusahaan ini sudah terdaftar.');
                }
            }],
            'password'     => ['required', 'string', 'confirmed', Password::defaults()],
            'plan'         => ['required', \Illuminate\Validation\Rule::in($selectablePlans)],
            'modules'      => [$selectableModules->isEmpty() ? 'nullable' : 'required', 'array'],
            'modules.*'    => [\Illuminate\Validation\Rule::in($selectableModules)],
            'users'        => 'nullable|integer|min:1',
            'cycle'        => 'nullable|in:' . implode(',', array_keys(Package::CYCLE_MONTHS)),
            'promo_code'   => 'nullable|string|max:50',
            // Paket Custom: user, storage & project dipilih sendiri.
            'custom_users'      => $isCustom ? 'required|integer|min:' . $customTemplate->min_users . '|max:' . $customTemplate->max_users : 'nullable',
            'custom_storage_gb' => $isCustom ? ['required', 'integer', \Illuminate\Validation\Rule::in($customTemplate->customStorageSteps())] : 'nullable',
            'custom_projects'   => $isCustom ? 'nullable|required_unless:custom_unlimited_projects,1|integer|min:1|max:' . $customTemplate->customRates()['max_projects'] : 'nullable',
            'custom_unlimited_projects' => 'nullable|boolean',
        ], [
            'custom_users.min'   => 'Paket Custom minimal :min user.',
            'custom_users.max'   => 'Paket Custom maksimal :max user. Lebih dari itu, hubungi sales.',
            'custom_storage_gb.*'        => 'Pilih storage paket Custom dari pilihan yang tersedia.',
            'custom_projects.required_unless' => 'Isi jumlah project paket Custom atau pilih Unlimited.',
            'custom_projects.*'          => 'Jumlah project paket Custom tidak valid.',
            'name.required'         => 'Nama lengkap wajib diisi.',
            'name.max'              => 'Nama lengkap maksimal :max karakter.',
            'email.required'        => 'Email kerja wajib diisi.',
            'email.email'           => 'Format email tidak valid, contoh: nama@perusahaan.com.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'company_name.max'      => 'Nama perusahaan maksimal :max karakter.',
            'password.required'     => 'Password wajib diisi.',
            'password.password.mixed'   => 'Password harus mengandung huruf besar & kecil.',
            'password.password.letters' => 'Password harus mengandung huruf.',
            'password.password.numbers' => 'Password harus mengandung angka.',
            'password.password.symbols' => 'Password harus mengandung simbol.',
            'email.unique'       => 'Email ini sudah terdaftar.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'modules.required'   => 'Pilih minimal satu modul aplikasi.',
            'modules.min'        => 'Pilih minimal satu modul aplikasi.',
        ]);

        $selectedPackage = $isCustom ? $customTemplate : $selectableTiers->firstWhere('slug', $request->plan);
        $selectedModules = $request->input('modules', []);

        $user = DB::transaction(function () use ($request, &$selectedPackage, $selectedModules, $isCustom) {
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
                'timezone'             => 'Asia/Jakarta',
                // Free = trial gratis selama duration_days paket (default 14 hari).
                // Paket berbayar = belum bayar, langsung diarahkan ke DOKU setelah akun
                // dibuat (lihat bawah); active_until di masa lalu supaya CheckActiveAccess
                // memaksa ke billing.renew kalau pembayaran belum selesai/dibatalkan.
                'active_until'         => $selectedPackage->price > 0
                    ? now()->subMinute()
                    : now()->addDays($selectedPackage->duration_days ?: 14),
            ]);

            $pkgIds = Package::whereIn('slug', $selectedModules)->pluck('id');
            $user->packages()->sync($pkgIds);

            // Custom: buat paket tier privat perusahaan dengan kuota pilihan; checkout di bawah memakai paket ini.
            if ($isCustom) {
                $selectedPackage = $selectedPackage->makeCompanyCustomPackage(
                    $company->id,
                    $request->integer('custom_storage_gb'),
                    $request->boolean('custom_unlimited_projects') ? null : $request->integer('custom_projects'),
                );
            }

            // Clone HRIS master templates for this company (hanya kalau modul HRIS dipilih)
            if (in_array('hris', $selectedModules, true)) {
                LeaveType::whereNull('company_id')->get()->each(function ($t) use ($company) {
                    $data = collect($t->toArray())->except(['id', 'company_id', 'created_at', 'updated_at'])->toArray();
                    LeaveType::updateOrCreate(['company_id' => $company->id, 'code' => $t->code], $data);
                });
                OvertimeRule::whereNull('company_id')->get()->each(function ($r) use ($company) {
                    $data = collect($r->toArray())->except(['id', 'company_id', 'created_at', 'updated_at'])->toArray();
                    OvertimeRule::updateOrCreate(
                        ['company_id' => $company->id, 'day_type' => $r->day_type, 'hour_from' => $r->hour_from, 'hour_to' => $r->hour_to],
                        $data
                    );
                });
            }

            Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
            $user->assignRole('admin');

            return $user;
        });

        $verificationUrl = \App\Notifications\QueuedVerifyEmail::urlFor($user);
        Mail::to($user->email)->send(new AccountCredentialsMail($user, $request->password, $verificationUrl));

        if ($selectedPackage->price > 0) {
            Auth::login($user);

            return redirect()->route('billing.checkout.show', [
                $selectedPackage,
                'users' => $selectedPackage->clampUsers($request->integer($isCustom ? 'custom_users' : 'users')),
                'cycle' => $request->input('cycle', 'monthly'),
                'promo' => Promo::normalizeCode($request->input('promo_code')),
            ]);
        }

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil! Silakan login dengan email dan password Anda, lalu verifikasi email untuk mengaktifkan akun.');
    }
}
