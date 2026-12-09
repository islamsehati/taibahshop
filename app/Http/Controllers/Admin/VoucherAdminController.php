<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class VoucherAdminController extends Controller
{
    /**
     * Cabang aktif user. Ambil dari session dulu, lalu dari data user.
     */
    private function activeBranchId(): ?int
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $id = session('active_branch_id') ?? $user->branch_id;

        return $id ? (int) $id : null;
    }

    private function activeBranch(): ?Branch
    {
        $id = $this->activeBranchId();

        return $id ? Branch::select('id', 'name')->find($id) : null;
    }

    private function isSuperAdmin(): bool
    {
        return (bool) Auth::user()?->isSuperAdmin();
    }

    /**
     * Daftar cabang yang boleh dipilih user ini.
     */
    private function branches()
    {
        if ($this->isSuperAdmin()) {
            return Branch::select('id', 'name')->orderBy('name')->get();
        }

        // Owner dan Admin hanya boleh memakai cabang aktifnya.
        return Branch::select('id', 'name')
            ->where('id', $this->activeBranchId())
            ->get();
    }

    /**
     * Cek hak akses ke satu voucher.
     */
    private function authorizeVoucher(Voucher $voucher): void
    {
        if ($this->isSuperAdmin()) {
            return;
        }

        $branchId = $this->activeBranchId();

        if ($voucher->branch_id !== null && (int) $voucher->branch_id === (int) $branchId) {
            return;
        }

        abort(403, 'Anda tidak boleh mengubah voucher cabang lain.');
    }

    private function rules(?Voucher $voucher = null): array
    {
        return [
            'code'         => [
                'required',
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->ignore($voucher?->id)->whereNull('deleted_at'),
            ],
            'name'         => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string'],
            'type'         => ['required', Rule::in([Voucher::TYPE_PERCENT, Voucher::TYPE_FIXED])],
            'value'        => ['required', 'numeric', 'min:0'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'quota'        => ['nullable', 'integer', 'min:0'],
            'start_date'   => ['nullable', 'date'],
            'end_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active'    => ['boolean'],
            'branch_id'    => ['nullable', 'exists:branches,id'],
        ];
    }

    private function payload(Request $request): array
    {
        $data = $request->validate($this->rules($request->route('voucher')));

        $data['code'] = strtoupper(trim($data['code']));
        $data['min_purchase'] = $data['min_purchase'] ?? 0;
        $data['max_discount'] = $data['max_discount'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        if ($this->isSuperAdmin()) {
            // Super admin: boleh pilih cabang, atau semua cabang (null).
            $data['branch_id'] = $data['branch_id'] ?? null;
        } else {
            // Owner dan Admin: voucher selalu milik cabang aktifnya.
            $data['branch_id'] = $this->activeBranchId();
        }

        if ($data['type'] === Voucher::TYPE_PERCENT && (float) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => 'Potongan persen tidak boleh lebih dari 100.',
            ]);
        }

        return $data;
    }

    /**
     * Data cabang untuk halaman form.
     */
    private function branchData(): array
    {
        return [
            'branches'        => $this->branches(),
            'activeBranch'    => $this->activeBranch(),
            'canChooseBranch' => $this->isSuperAdmin(),
        ];
    }

    public function index(Request $request)
    {
        $branchId = $this->activeBranchId();

        $vouchers = Voucher::query()
            ->with('branch:id,name')
            ->when(! $this->isSuperAdmin() || $branchId, function ($q) use ($branchId) {
                // Voucher cabang aktif + voucher semua cabang (hanya baca).
                $q->forBranch($branchId);
            })
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->where('code', 'like', "%{$request->search}%")
                        ->orWhere('name', 'like', "%{$request->search}%");
                });
            })
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/Voucher/Index', [
            'vouchers'         => $vouchers,
            'filters'          => $request->only('search'),
            'activeBranch'     => $this->activeBranch(),
            'canManageGlobal'  => $this->isSuperAdmin(),
        ]);
    }

    /**
     * Riwayat pemakaian satu voucher: siapa, kapan, order mana, berapa potongannya.
     */
    public function usages(Request $request, Voucher $voucher)
    {
        // Voucher semua cabang boleh dilihat semua admin. Voucher cabang lain: tolak.
        if (! $this->isSuperAdmin()
            && $voucher->branch_id !== null
            && (int) $voucher->branch_id !== (int) $this->activeBranchId()) {
            abort(403, 'Anda tidak boleh melihat voucher cabang lain.');
        }

        $status = $request->get('status');
        $search = $request->get('search');

        $usages = VoucherUsage::query()
            ->with(['order:id,code', 'user:id,name', 'branch:id,name', 'userCre:id,name'])
            ->where('voucher_id', $voucher->id)
            ->when($status === 'active', fn ($q) => $q->whereNull('released_at'))
            ->when($status === 'released', fn ($q) => $q->whereNotNull('released_at'))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('order_code', 'like', "%{$search}%")
                        ->orWhere('user_alias', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $base = VoucherUsage::where('voucher_id', $voucher->id);

        return Inertia::render('Admin/Voucher/Usages', [
            'voucher' => [
                'id'         => $voucher->id,
                'code'       => $voucher->code,
                'name'       => $voucher->name,
                'quota'      => $voucher->quota,
                'used_count' => $voucher->used_count,
                'branch'     => $voucher->branch?->name,
            ],
            'usages' => $usages,
            'summary' => [
                'total'          => (clone $base)->count(),
                'active'         => (clone $base)->whereNull('released_at')->count(),
                'released'       => (clone $base)->whereNotNull('released_at')->count(),
                'total_discount' => (float) (clone $base)->whereNull('released_at')->sum('discount_amount'),
            ],
            'filters' => $request->only('status', 'search'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Voucher/Create', $this->branchData());
    }

    public function store(Request $request)
    {
        $data = $this->payload($request);
        $data['created_by'] = $request->user()->id;

        Voucher::create($data);

        return redirect()
            ->route('admin.voucher.index')
            ->with('success', 'Voucher berhasil ditambahkan');
    }

    public function edit(Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);

        return Inertia::render('Admin/Voucher/Edit', [
            'voucher' => [
                'id'           => $voucher->id,
                'code'         => $voucher->code,
                'name'         => $voucher->name,
                'description'  => $voucher->description,
                'type'         => $voucher->type,
                'value'        => (float) $voucher->value,
                'min_purchase' => (float) $voucher->min_purchase,
                'max_discount' => (float) $voucher->max_discount,
                'quota'        => $voucher->quota,
                'used_count'   => $voucher->used_count,
                'start_date'   => $voucher->start_date?->format('Y-m-d\TH:i'),
                'end_date'     => $voucher->end_date?->format('Y-m-d\TH:i'),
                'is_active'    => $voucher->is_active,
                'branch_id'    => $voucher->branch_id,
            ],
        ] + $this->branchData());
    }

    public function update(Request $request, Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);

        $data = $this->payload($request);
        $data['updated_by'] = $request->user()->id;

        $voucher->update($data);

        return redirect()
            ->route('admin.voucher.index')
            ->with('success', 'Voucher berhasil diperbarui');
    }

    public function destroy(Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);

        $voucher->deleted_by = Auth::id();
        $voucher->save();
        $voucher->delete();

        return redirect()
            ->route('admin.voucher.index')
            ->with('success', 'Voucher berhasil dihapus');
    }

    /**
     * Ubah status aktif secara cepat.
     */
    public function toggleActive(Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);

        $voucher->update([
            'is_active'  => ! $voucher->is_active,
            'updated_by' => Auth::id(),
        ]);

        return back()->with('success', 'Status voucher diubah');
    }
}
