<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        return view('superadmin.promos', [
            'promos'    => Promo::with('company')->withCount(['orders as used_by_count' => fn ($q) => $q->where('status', 'paid')->select(\DB::raw('count(distinct company_id)'))])->orderByDesc('start_date')->orderByDesc('id')->get(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $promo = Promo::create($this->validated($request));

        return back()->with('success', "Promo {$promo->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($this->validated($request));

        return back()->with('success', "Promo {$promo->name} berhasil diperbarui.");
    }

    public function toggle(Promo $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', 'Status promo diperbarui.');
    }

    public function destroy(Promo $promo)
    {
        $promo->delete();

        return back()->with('success', 'Promo berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['code' => Promo::normalizeCode($request->input('code'))]);

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'code'           => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/',
                \Illuminate\Validation\Rule::unique('promos', 'code')->ignore($request->route('promo'))],
            'company_id'     => 'nullable|exists:companies,id',
            'discount_type'  => 'required|in:' . implode(',', array_keys(Promo::TYPES)),
            'discount_value' => ['required', 'numeric', 'min:0.01', $request->input('discount_type') === 'percent' ? 'max:100' : 'max:9999999999'],
            'period_type'    => 'required|in:' . implode(',', array_keys(Promo::PERIOD_TYPES)),
            'duration_value' => 'required_if:period_type,usage|nullable|integer|min:1|max:3650',
            'duration_unit'  => 'required_if:period_type,usage|nullable|in:' . implode(',', array_keys(Promo::DURATION_UNITS)),
            'start_date'     => 'required|date',
            'end_date'       => 'nullable|date|after_or_equal:start_date',
            'notes'          => 'nullable|string|max:255',
        ], ['code.regex' => 'Kode promo hanya boleh huruf, angka, - dan _ (tanpa spasi).'], [
            'name'           => 'nama promo',
            'code'           => 'kode promo',
            'company_id'     => 'perusahaan',
            'discount_type'  => 'tipe potongan',
            'discount_value' => 'nilai potongan',
            'period_type'    => 'jenis periode',
            'duration_value' => 'lama masa promo',
            'duration_unit'  => 'satuan masa promo',
            'start_date'     => 'tanggal mulai',
            'end_date'       => 'tanggal berakhir',
        ]);

        $data['company_id'] = $data['company_id'] ?: null;
        if ($data['period_type'] !== 'usage') {
            $data['duration_value'] = $data['duration_unit'] = null;
        }
        $data['is_active']  = $request->boolean('is_active');

        return $data;
    }
}
