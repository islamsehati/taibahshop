<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OngkosKirim;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OngkosKirimController extends Controller
{
    private function rules(?OngkosKirim $ongkosKirim = null): array
    {
        return [
            'village_code'  => [
                'required',
                'string',
                'max:20',
                Rule::unique('ongkos_kirims', 'village_code')->ignore($ongkosKirim?->id),
            ],
            'village_name'  => ['required', 'string', 'max:255'],
            'district_code' => ['nullable', 'string', 'max:20'],
            'district_name' => ['required', 'string', 'max:255'],
            'city_code'     => ['nullable', 'string', 'max:20'],
            'city_name'     => ['required', 'string', 'max:255'],
            'radius'        => ['nullable', 'numeric', 'min:0'],
            'cost'          => ['required', 'numeric', 'min:0'],
        ];
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        $ongkosKirim = OngkosKirim::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('village_code', 'like', "%{$search}%")
                        ->orWhere('village_name', 'like', "%{$search}%")
                        ->orWhere('district_name', 'like', "%{$search}%")
                        ->orWhere('city_name', 'like', "%{$search}%");
                });
            })
            // Urutan: desa di Kecamatan Gringsing terlebih dahulu, lalu semua desa berdasarkan radius terkecil.
            ->orderByRaw("CASE WHEN district_name = 'Gringsing' THEN 0 ELSE 1 END")
            ->orderBy('radius')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('settings/ongkos_kirim', [
            'ongkosKirim' => $ongkosKirim,
            'filters'     => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['radius'] = $data['radius'] ?? 0;

        OngkosKirim::create($data);

        return back()->with('success', 'Ongkos kirim berhasil ditambahkan.');
    }

    public function update(Request $request, OngkosKirim $ongkosKirim)
    {
        $data = $request->validate($this->rules($ongkosKirim));
        $data['radius'] = $data['radius'] ?? 0;

        $ongkosKirim->update($data);

        return back()->with('success', 'Ongkos kirim berhasil diperbarui.');
    }

    public function destroy(OngkosKirim $ongkosKirim)
    {
        $ongkosKirim->delete();

        return back()->with('success', 'Ongkos kirim berhasil dihapus.');
    }
}
