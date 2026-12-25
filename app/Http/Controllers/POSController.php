<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Order;
use App\Models\OngkosKirim;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class POSController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        $perpage = (int) $request->get('per_page', 100);
        $allowedSorts = ['name', 'price', 'stock', 'created_at', 'updated_at'];
        $sortBy = $request->get('sort_by', 'updated_at');
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'updated_at';
        }
        $sortDirection = $request->get('sort_direction', 'desc') === 'asc' ? 'asc' : 'desc';

        // 🔍 Search produk
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // 🏷️ Filter kategori (MANY TO MANY)
        if ($request->filled('categories')) {
            $categoryIds = explode(',', $request->categories);

            $query->whereHas('categories', function ($q) use ($categoryIds) {
                $q->whereIn('categories.id', $categoryIds);
            });
        }

        // 🏭 Filter brand (masih single)
        if ($request->filled('brands')) {
            $brandIds = explode(',', $request->brands);
            $query->whereIn('brand_id', $brandIds);
        }

        // 📦 Produk
        $products = $query
            ->whereIsActive(true)
            ->whereBranchId(Auth::user()->branch_id)
            ->with(['categories:id,name', 'brand:id,name'])
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perpage)
            ->withQueryString();

        // Jangan kirim gambar yang filenya tidak ada, agar tidak memicu 403.
        $products->getCollection()->transform(function ($product) {
            $product->images = collect($product->images ?? [])
                ->filter(fn ($image) => Storage::disk('public')->exists(ltrim($image, '/')))
                ->values()
                ->all();

            return $product;
        });

        return Inertia::render('POS/Index', [
            'products' => $products,
            'search' => $request->get('search', ''),
            'users' => User::whereNotIn('id', [1])
                ->where(function ($q) {
                    $q->where('class', 'like', '%customer%')
                      ->orWhereNull('class');
                })
                ->select('id', 'name', 'username')->get(),

            // 🏷️ Kategori aktif berdasarkan produk & cabang
            'categories' => Category::whereIn('id',
                DB::table('category_product')
                    ->join('products', 'products.id', '=', 'category_product.product_id')
                    ->where('products.branch_id', Auth::user()->branch_id)
                    ->select('category_product.category_id')
                    ->distinct()
                    ->pluck('category_id')
            )->select('id', 'name')->get(),

            // 🏭 Brand aktif
            'brands' => Brand::whereIn('id',
                Product::where('branch_id', Auth::user()->branch_id)
                    ->select('brand_id')
                    ->distinct()
                    ->pluck('brand_id')
            )->select('id', 'name')->get(),

            'allProductForText' => Product::select('id', 'sku', 'barcode', 'name', 'slug', 'price')
                ->whereBranchId(Auth::user()->branch_id)
                ->get(),

            // 🚚 Daftar wilayah ongkos kirim (Batang & Kendal)
            'ongkosKirim' => OngkosKirim::orderBy('id')
                ->get(['id', 'village_name', 'district_name', 'city_name', 'cost'])
        ]);
    }


    
    public function checkout(Request $request)
    {
        $payload = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'user_alias'  => 'nullable|string|max:255',
            'date' => 'required|date',
            'type' => 'required|in:dine_in,self_pickup,delivery,dine_in_m,self_pickup_m,delivery_m',
            'delivery_to' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'payment_method' => 'required|string',
            'discount' => 'required|numeric|min:0',
            'charge' => 'required|numeric|min:0',
            'tax' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where(fn ($q) => $q->where('branch_id', Auth::user()->branch_id)),
            ],
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity_mins' => 'required|integer|min:1',
            'voucher_code' => 'nullable|string|max:50',
        ]);

        try {
            $order = DB::transaction(function () use ($payload) {

                // 🎟️ Semua angka dihitung ulang di server.
                // Harga item diambil dari database, bukan dari browser.
                $productIds = collect($payload['items'])
                    ->pluck('product_id')
                    ->filter()
                    ->unique()
                    ->values();

                $products = collect();

                if ($productIds->isNotEmpty()) {
                    $products = Product::whereIn('id', $productIds)
                        ->where('branch_id', Auth::user()->branch_id)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');
                }

                $normalizedItems = [];
                $subTotal = 0.0;

                foreach ($payload['items'] as $it) {
                    $product = null;

                    if (! empty($it['product_id'])) {
                        $product = $products->get((int) $it['product_id']);

                        if (! $product) {
                            throw ValidationException::withMessages([
                                'items' => 'Product tidak ditemukan',
                            ]);
                        }
                    }

                    $price = $product ? (float) $product->price : (float) $it['price'];
                    $qty = (int) $it['quantity_mins'];
                    $lineSubtotal = $price * $qty;
                    $subTotal += $lineSubtotal;

                    $normalizedItems[] = [
                        'product'  => $product,
                        'name'     => $product?->name ?? $it['name'],
                        'price'    => $price,
                        'qty'      => $qty,
                        'subtotal' => $lineSubtotal,
                    ];
                }

                // Baris voucher dikunci supaya kuota tidak terpakai dua kali.
                $voucher = null;
                $voucherDiscount = 0.0;

                if (! empty($payload['voucher_code'])) {
                    $voucher = Voucher::requireUsable(
                        $payload['voucher_code'],
                        $subTotal,
                        Auth::user()->branch_id,
                        true
                    );
                    $voucherDiscount = $voucher->calculateDiscount($subTotal);
                }

                $manualDiscount = min(max((float) ($payload['discount'] ?? 0), 0), $subTotal);
                $voucherDiscount = min(max($voucherDiscount, 0), max($subTotal - $manualDiscount, 0));
                $totalDiscount = $manualDiscount + $voucherDiscount;
                $charge = max((float) ($payload['charge'] ?? 0), 0);
                $tax = max((float) ($payload['tax'] ?? 0), 0);
                $paidAmount = max((float) ($payload['paid_amount'] ?? 0), 0);
                $grandTotal = $subTotal - $totalDiscount + $charge + $tax;
                $changeAmount = $paidAmount - $grandTotal;

                $queue = Order::where('branch_id', Auth::user()->branch_id)
                    ->whereBetween('date', [
                        Carbon::parse($payload['date'])->startOfDay(),
                        Carbon::parse($payload['date'])->endOfDay(),
                    ])
                    ->lockForUpdate()
                    ->max('q');
                $queue = ($queue ?? 0) + 1;

                $order = Order::create([
                    'q' => $queue ,
                    'status' => 'new',
                    'notes' => $payload['notes'] ?? null,
                    'payment_method' => $payload['payment_method'],
                    'sub_total' => $subTotal,
                    'discount' => $totalDiscount,
                    'charge' => $charge,
                    'tax' => $tax,
                    'grand_total' => $grandTotal,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                    'voucher_id' => $voucher?->id,
                    'voucher_code' => $voucher?->code,
                    'voucher_discount' => $voucherDiscount,
                    'meta' => [],                    
                    'user_id' => $payload['user_id'],
                    'user_alias' => $payload['user_alias'] ?? 'Cust',
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                    'branch_id' => Auth::user()->branch_id,
                    'date' => Carbon::parse($payload['date'])->toDateTimeString(),
                    'type' => $payload['type'],
                    'delivery_to' => in_array($payload['type'], ['delivery', 'delivery_m'], true)
                        ? ($payload['delivery_to'] ?? null)
                        : null,
                ]);

                // tambah hitungan pemakaian voucher + catat riwayat
                if ($voucher) {
                    $voucher->incrementUsage();
                    VoucherUsage::record($order, $voucher, $voucherDiscount);
                }

                // refresh untuk memastikan timestamp terisi
                $order->refresh();
                $createdAt = $order->created_at->format('YmdHis');
                $order->update([
                    'code' => 'ORD'.$createdAt.'#'.Auth::user()->branch_id.'-'.Auth::user()->id,
                ]);

                $qtyPerProduct = collect($payload['items'])
                    ->whereNotNull('product_id')
                    ->groupBy('product_id')
                    ->map(fn ($rows) => $rows->sum('quantity_mins'));

                /**
                 * SIMPAN ORDER ITEMS (loop terpisah)
                 */
                foreach ($normalizedItems as $it) {
                    $product = $it['product'];

                    $order->items()->create([
                        'product_id' => $product?->id,
                        'name'       => $it['name'],
                        'cost'       => $product?->cost ?? 0,
                        'price'      => $it['price'],
                        'quantity_mins'   => $it['qty'],
                        'subtotal'   => $it['subtotal'],
                        'totalcost'   => ($product?->cost ?? 0) * $it['qty'],
                        'totalweight'   => ($product?->weight ?? 0) * $it['qty'],
                        'user_id'    => $order->user_id,
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                        'branch_id'  => Auth::user()->branch_id,
                        'date'       => $order->date,
                    ]);
                }


                /**
                 * DECREMENT STOK KE DATABASE
                 */
                foreach ($qtyPerProduct as $productId => $totalQty) {
                    Product::where('id', $productId)
                        ->decrement('stock', $totalQty);
                }

                $stokPayment = $order->payments()->create([
                    'mutation_type' => 'Stok Terjual',
                    'currency' => 'IDR',
                    'debit_akun' => 'LR-DB Stok Terjual',
                    'kredit_akun' => 'NR-DB Persediaan',
                    'nominal' => $order->items()->sum('totalcost'),
                    'user_id' => $order->user_id,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                    'branch_id' => Auth::user()->branch_id,
                    'date' => $order->date,
                ]);

                $this->applyPaymentMutation($stokPayment);

                $piutangPayment = $order->payments()->create([
                    'mutation_type' => 'Piutang Penjualan',
                    'currency' => 'IDR',
                    'debit_akun' => 'NR-DB Piutang Penjualan',
                    'kredit_akun' => 'LR-KR Penjualan Kasir',
                    'nominal' => $order->grand_total,
                    'user_id' => $order->user_id,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                    'branch_id' => Auth::user()->branch_id,
                    'date' => $order->date,
                ]);

                $this->applyPaymentMutation($piutangPayment);

                $cashPayment = $order->payments()->create([
                    'mutation_type' => 'Penjualan',
                    'currency' => 'IDR',
                    'payment_method' => $order->payment_method,
                    'debit_akun' => $this->resolveAkunCashBank($order->payment_method),
                    'kredit_akun' => 'NR-DB Piutang Penjualan',
                    'nominal_plus' => $order->paid_amount,
                    'nominal_mins' => $order->change_amount > 0 ? $order->change_amount : 0,
                    'nominal' => $order->paid_amount > 0
                        ? ($order->paid_amount - max($order->change_amount, 0))
                        : 0,
                    'user_id' => $order->user_id,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                    'branch_id' => Auth::user()->branch_id,
                    'date' => $order->date,
                ]);

                $this->applyPaymentMutation($cashPayment);

                return $order;

            });

            return response()->json([
                'ok' => true,
                'order_antrian' => $order->q,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('POS CHECKOUT ERROR: ' . $e->getMessage());

            return response()->json([
                'ok' => false,
                'message' => 'Checkout gagal. Silakan coba lagi.',
            ], 500);
        }
    }





    /**
     * Cek voucher dari halaman POS. Tidak menyimpan apa pun.
     */
    public function checkVoucher(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'sub_total' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $voucher = Voucher::requireUsable(
                $data['code'],
                (float) $data['sub_total'],
                Auth::user()->branch_id
            );
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'code' => $voucher->code,
            'name' => $voucher->name,
            'discount' => $voucher->calculateDiscount((float) $data['sub_total']),
        ]);
    }

    ////////////// ACCOUNT BALANCE HELPERS //////////

    private function resolveAkunCashBank(string $paymentMethod): string
    {
        return 'NR-DB CASH / BANK (' . strtoupper($paymentMethod) . ')';
    }

    private function applyPaymentMutation(Payment $payment)
    {
        // Debit
        $this->mutateAccountBalance(
            $payment->branch_id,
            $payment->debit_akun,
            $payment->nominal,
            'debit'
        );

        // Kredit
        $this->mutateAccountBalance(
            $payment->branch_id,
            $payment->kredit_akun,
            $payment->nominal,
            'credit'
        );
    }

    private function mutateAccountBalance(
        int $branchId,
        string $akun,
        float $amount,
        string $type // 'debit' | 'credit'
    ) {
        $account = AccountBalance::where('branch_id', $branchId)
            ->where('akun', $akun)
            ->lockForUpdate()
            ->first();

        if (! $account) {
            $account = AccountBalance::create([
                'branch_id' => $branchId,
                'akun'      => $akun,
                'balance'   => 0,
            ]);
        }

        /**
         * Konvensi:
         * debit  => balance + amount
         * credit => balance - amount
         */
        if ($type === 'debit') {
            $account->increment('balance', $amount);
        }

        if ($type === 'credit') {
            $account->decrement('balance', $amount);
        }
    }    

}