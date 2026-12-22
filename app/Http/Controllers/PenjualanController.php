<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OngkosKirim;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\Models\Notification;
use App\Models\ReturnItem;
use Picqer\Barcode\BarcodeGeneratorSVG;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;


class PenjualanController extends Controller
{
    // Tampilkan form
    public function create()
    {
        return inertia('Penjualan/Create', [
            'defaultDate' => now()->format('Y-m-d\TH:i'),
            'users' => User::whereNotIn('id', [1])->where('class', 'like', "%customer%")->get(),
        ]);
    }

    // Simpan penjualan baru
public function store(Request $request)
{
    $data = $request->validate([
        'date'       => 'required|date',
        'type'       => 'required|in:dine_in,self_pickup,delivery,dine_in_m,self_pickup_m,delivery_m',
        'notes'      => 'nullable|string',
        'user_id'    => 'required|exists:users,id',
        'user_alias' => 'nullable|string|max:255',
    ]);

    $order = DB::transaction(function () use ($data) {

        // Hitung nomor antrian (Q) per cabang & tanggal
        $queue = Order::where('branch_id', Auth::user()->branch_id)
            ->whereBetween('date', [
                Carbon::parse($data['date'])->startOfDay(),
                Carbon::parse($data['date'])->endOfDay(),
            ])
            ->lockForUpdate()
            ->max('q');

        $queue = ($queue ?? 0) + 1;

        // Buat penjualan
        $order = Order::create([
            'q' => $queue,
            'status' => 'new',
            'notes' => $data['notes'] ?? null,
            'user_id' => $data['user_id'],
            'user_alias' => $data['user_alias'] ?? null,
            'branch_id' => Auth::user()->branch_id,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
            'type' => $data['type'],
            'date' => Carbon::parse($data['date'])->toDateTimeString(),
            'sub_total' => 0,
            'discount' => 0,
            'charge' => 0,
            'tax' => 0,
            'grand_total' => 0,
            'paid_amount' => 0,
            'change_amount' => 0,
        ]);

        // Refresh & buat code transaksi
        $order->refresh();
        $createdAt = $order->created_at->format('YmdHis');
        $order->update([
            'code' => 'ORD'.$createdAt.'#'.Auth::user()->branch_id.'-'.Auth::user()->id,
        ]);

        // --- Buat jejak payment sesuai Checkout POS ---
        // 1. Stok Terjual
        $stokPayment = $order->payments()->create([
            'mutation_type' => 'Stok Terjual',
            'currency' => 'IDR',
            'debit_akun' => 'LR-DB Stok Terjual',
            'kredit_akun' => 'NR-DB Persediaan',
            'nominal' => $order->sub_total,
            'user_id' => $order->user_id,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
            'branch_id' => Auth::user()->branch_id,
            'date' => $order->date,
        ]);
        $this->applyPaymentMutation($stokPayment);

        // 2. Piutang Penjualan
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

        // 3. Penjualan (Cash)
        $cashPayment = $order->payments()->create([
            'mutation_type' => 'Penjualan',
            'currency' => 'IDR',
            'payment_method' => 'cash',
            'debit_akun' => $this->resolveAkunCashBank('cash'),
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

    return redirect()
        ->route('penjualan.show', $order)
        ->with('success', 'Order baru berhasil dibuat');
}

public function destroy(Order $order)
{
    // Safety: pastikan order milik cabang aktif
    if ($order->branch_id !== Auth::user()->branch_id) {
        abort(403);
    }

            if (Auth::user()->level == null) {
                return back()->with('error', 'Anda tidak berhak menghapus');
            }    

    DB::transaction(function () use ($order) {

        $nominalDeleted = $order->grand_total;

        // Lepas voucher supaya kuota terpakai kembali.
        $this->releaseVoucher($order);

        if ($order->change_amount > 0) {
        $kembalianIni = $order->payments()->where('mutation_type', 'Kembalian')->get()->sortBy('date')->last()->kredit_akun;
        $this->mutateAccountBalance(
            $order->branch_id,
            $kembalianIni,
            $order->change_amount,
            'credit'
            );
        $this->mutateAccountBalance(
            $order->branch_id,
            'NR-DB Piutang Penjualan',
            $order->change_amount,
            'debit'
            );
        }            

        /**
         * ============================
         * 1️⃣ ROLLBACK PAYMENT (SEMUA)
         * ============================
         */
        $payments = $order->payments()->lockForUpdate()->get();

        foreach ($payments as $payment) {
            // rollback saldo akun
            $this->rollbackPaymentMutation($payment);

            // soft delete payment
            $payment->update(['deleted_by' => Auth::id()]);
            $payment->delete();
        }

        /**
         * ============================
         * 2️⃣ ROLLBACK STOK ITEM
         * ============================
         */
        $items = $order->items()->lockForUpdate()->get();

        foreach ($items as $item) {

            // catat retur
            $order->returns()->create([
                'branch_id' => $order->branch_id,
                'date' => now(),
                'notes' => 'dihapus',
                'product_id' => $item->product->id,
                'name' => $item->name,
                'cost' => $item->cost,
                'quantity_plus' => $item->quantity_plus,
                'price' => $item->price,
                'quantity_mins' => $item->quantity_mins, 
                'subtotal' => $item->subtotal,        
                'totalweight' => $item->totalweight,        
                'status' => 'return',        
                'user_id' => $item->user_id,
                'created_by' => Auth::user()->id,
                'updated_by' => Auth::user()->id,
            ]);

            // lock product
            $product = Product::where('id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if ($product) {
                // kembalikan stok
                $product->increment('stock', $item->quantity_mins);
            }

            // soft delete item
            $item->update(['deleted_by' => Auth::id()]);

            $item->delete();
        }

        /**
         * ============================
         * 3️⃣ HAPUS ORDER INDUK
         * ============================
         */
        $order->update([
            'updated_by' => Auth::id(),
        ]);

        $order->delete();

        /**
         * ============================
         * Notifikasi
         * ============================
         */        
        Notification::create([
            'branch_id' => $order->branch_id,
            'actor_id'  => Auth::user()->id,
            'audience'  => 'admin',
            'type'      => 'order.deleted',
            'notifiable_type' => Order::class,
            'notifiable_id'   => $order->id,
            'data' => [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'nominal'     => $nominalDeleted,
            ],
        ]);
    });

    return back()->with('success', 'Order berhasil dihapus & seluruh transaksi di-rollback');
}



    public function index(Request $request)
    {
        $paymentStatus = $request->get('payment_status', 'all');
        $orderStatus   = $request->get('order_status');
        $search        = $request->get('search', '');
                
        $startDate = $request->get('start_date')
            ?? Carbon::parse('2026-01-01 00:00:00')->toDateString();

        $endDate = $request->get('end_date')
            ?? Carbon::today()->addDays(7)->toDateString();


        // ===============================
        // BASE QUERY (SATU SUMBER KEBENARAN)
        // ===============================
        $baseQuery = Order::query()->whereBranchId(Auth::user()->branch_id)
            ->with(['items', 'user'])

            ->when($startDate, function ($q) use ($startDate) {
                $q->whereDate('date', '>=', $startDate);
            })
            ->when($endDate, function ($q) use ($endDate) {
                $q->whereDate('date', '<=', $endDate);
            })

            ->when($paymentStatus === 'paid', fn ($q) =>
                $q->whereColumn('paid_amount', '>=', 'grand_total')
            )
            ->when($paymentStatus === 'unpaid', fn ($q) =>
                $q->whereColumn('paid_amount', '<', 'grand_total')
            )
            ->when(
                $orderStatus,
                fn ($q) => $q->where('status', $orderStatus),
                fn ($q) => $q->where('status', '!=', 'canceled')
            )
            ->when($search, function ($q) use ($search) {
                $q->where(function ($x) use ($search) {
                    $x->where('code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) =>
                        $u->where('name', 'like', "%{$search}%")
                    )
                    ->orWhere('user_alias', 'like', "%{$search}%")
                    ->orWhere('voucher_code', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
                });
            });

        // ===============================
        // SUMMARY (TIDAK TERPENGARUH PAGINATION)
        // ===============================
        $summary = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as total_order,
                SUM(grand_total) as total_grand,
                SUM(paid_amount) - SUM(GREATEST(paid_amount - grand_total, 0)) as total_paid,
                SUM(GREATEST(grand_total - paid_amount, 0)) as total_unpaid
            ')
            ->first();

        // ===============================
        // PAGINATED DATA
        // ===============================
        $orders = (clone $baseQuery)
            ->latest()
            ->paginate(60)
            ->withQueryString();

        $orderUnpaid =  Order::whereBranchId(Auth::user()->branch_id)->where('change_amount', '<', 0)->count();

        return inertia('Penjualan/Index', [
            'orders'  => $orders,
            'orderUnpaid' => $orderUnpaid,
            'summary' => $summary,
            'filters' => [
                'payment_status' => $paymentStatus,
                'order_status'   => $orderStatus,
                'search'         => $search,
                'start_date'     => $startDate,
                'end_date'       => $endDate,
            ],
        ]);
    }



    public function show(Order $order)
    {
        $order->load([
            'user',
            'userCre',
            'userUpd',
            'items.product',
            'payments' => fn($q) => $q
                ->where('mutation_type', 'Penjualan')
                ->orderBy('date', 'asc'),
        ]);
        $products = Product::select('id','name','price','stock')->whereBranchId(Auth::user()->branch_id)->orderBy('name')->get();
        $ongkosKirim = OngkosKirim::orderBy('id')
            ->get(['id', 'village_name', 'district_name', 'city_name', 'cost']);

        return Inertia::render('Penjualan/Show', [
            'order' => $order,
            'products' => $products,
            'ongkosKirim' => $ongkosKirim,
        ]);
    }

    public function editInfo(Request $request, Order $order)
    {
        if ($order->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        } 
    
        $request->validate([
            'date'   => 'required|date',
            'status' => 'required|in:new,processing,shipped,delivered,canceled',
            'type' => 'required|in:dine_in,self_pickup,delivery,dine_in_m,self_pickup_m,delivery_m',
            'delivery_to' => 'nullable|string|max:255',
            'charge' => 'nullable|numeric|min:0',
        ]);

        $totalPayment = $order->payments()->sum('nominal_plus');

        if ($request->status === 'canceled' && $totalPayment > 0) {
                return back()->with('error', 'Nol-kan payment yang sudah ada untuk bisa cancel.');     
        }

        $wasCanceled = $order->status === 'canceled';
        $isCanceled  = $request->status === 'canceled';
        $releasedCode = null;
        $chargeChanged = $request->has('delivery_to') && $request->filled('charge');

        DB::transaction(function () use ($order, $request, $wasCanceled, $isCanceled, $chargeChanged, &$releasedCode) {

            $update = [
                'date'   => $request->date,
                'status' => $request->status,
                'type' => $request->type,
                'notes' => $request->notes ?? '',
                'updated_by' => Auth::id(),
            ];

            // Jangan hapus tujuan pengiriman saat permintaan tidak mengirim field ini
            // (mis. update status dari halaman daftar penjualan).
            if ($request->has('delivery_to')) {
                $update['delivery_to'] = $request->filled('delivery_to') ? $request->delivery_to : null;
            }

            // Ongkir mengikuti desa tujuan yang dipilih.
            if ($chargeChanged) {
                $update['charge'] = $request->charge;
            }

            $order->update($update);

            $order->items()->update([
                'date'   => $order->date,
                'status'   => $order->status,
                'updated_by' => Auth::id(),
            ]);

            $needRecalc = $chargeChanged;

            // 🎟️ Order dibatalkan: lepas voucher supaya kuota dan diskon tidak tertinggal.
            if (! $wasCanceled && $isCanceled && $order->voucher_id) {
                $releasedCode = $order->voucher_code;

                $this->releaseVoucher($order);
                $order->update(['updated_by' => Auth::id()]);
                $needRecalc = true;
            }

            if ($needRecalc) {
                $this->recalculate($order);
            }
        });

        $message = 'Info Order berhasil diperbarui.';

        if ($releasedCode) {
            $message .= ' Voucher '.$releasedCode.' dilepas dan kuotanya kembali.';
        }

        return back()->with('success', $message);
        
    }

    public function storeItem(Request $request, Order $order)
    {
        if ($order->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        } 

        if ($order->status === 'canceled') {
            return back()->with('error', 'Order yang dibatalkan tidak bisa diubah.');
        }

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric',
            'quantity_mins' => 'required|numeric|min:1',
        ]);

        $voucherWarning = null;

        DB::transaction(function () use ($data, $order, &$voucherWarning) {

            // 🔒 Lock product
            $product = Product::where('id', $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // ❌ stok tidak cukup
            // if ($product->stock < $data['quantity_mins']) {
            //     throw new \Exception("Stok {$product->name} tidak mencukupi");
            // }

            $data['name'] = $product->name;
            $data['cost'] = $product->cost;
            $data['subtotal'] = $data['price'] * $data['quantity_mins'];
            $data['totalcost'] = $product->cost * $data['quantity_mins'];
            $data['totalweight'] = $product->weight * $data['quantity_mins'];
            $data['user_id'] = $order->user_id;
            $data['created_by'] = Auth::id();
            $data['branch_id'] = $order->branch_id;
            $data['date'] = $order->date;
            $data['status'] = $order->status;

            // ➕ tambah item
            $order->items()->create($data);

            // ➖ kurangi stok (atomic)
            Product::where('id', $product->id)
                ->decrement('stock', $data['quantity_mins']);

            // 🔄 recalculate total
            $voucherWarning = $this->recalculate($order);
        });

        return $this->itemResponse('Item berhasil ditambahkan', $voucherWarning);
    
    }

    public function updateItem(Request $request, OrderItem $item)
    {
        if ($item->itemable->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        }      

        if ($item->itemable->status === 'canceled') {
            return back()->with('error', 'Order yang dibatalkan tidak bisa diubah.');
        }

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric',
            'quantity_mins' => 'required|numeric|min:0',
        ]);

        $voucherWarning = null;

        DB::transaction(function () use ($data, $item, &$voucherWarning) {

            /**
             * =====================================================
             * 1. SNAPSHOT DATA LAMA (UNTUK NOTIFIKASI)
             * =====================================================
             */
            $oldProductName = $item->product->name ?? '-';
            $oldProductId   = $item->product_id;
            $oldQty         = (int) $item->quantity_mins;
            $oldSubtotal         = $item->subtotal;

            $order     = $item->itemable;
            $orderId   = $order?->id;
            $orderCode   = $order?->code;
            $branchId  = Auth::user()->branch_id;
            $actorId   = Auth::id();

            /**
             * =====================================================
             * 2. DATA BARU
             * =====================================================
             */
            $newProductId   = (int) $data['product_id'];
            $newQty         = (int) $data['quantity_mins'];

            /**
             * LOCK PRODUCT (URUT BERDASARKAN ID → ANTI DEADLOCK)
            */
            $productIds = collect([$oldProductId, $newProductId])
            ->unique()
            ->sort()
            ->values();
            
            $products = Product::whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
            
            $oldProduct = $products->get($oldProductId);
            $newProduct = $products->get($newProductId);
            
            if (!$oldProduct || !$newProduct) {
                throw new \Exception('Product tidak ditemukan');
                }

            /**
             * =========================
             * CASE 1: PRODUCT TIDAK BERUBAH
             * =========================
             */
            if ($oldProductId == $newProductId) {
                $delta = $newQty - $oldQty;
                $returnQty = $oldQty - $newQty;

                //CATAT RETUR 
                $order->returns()->create([
                    'branch_id' => $order->branch_id,
                    'date' => now(),
                    'notes' => 'diubah (item sama)',
                    'product_id' => $oldProduct->id,
                    'name' => $oldProduct->name,
                    'cost' => $oldProduct->cost,
                    'quantity_plus' => 0,
                    'price' => $oldProduct->price,
                    'quantity_mins' => $returnQty,
                    'subtotal' => $returnQty * $oldProduct->price,
                    'totalweight' => $returnQty * $oldProduct->weight,
                    'status' => 'return',
                    'user_id' => $item->user_id,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
                        

                $item->update([
                    'price'        => $data['price'],
                    'quantity_mins'=> $newQty,
                    'subtotal'     => $data['price'] * $newQty,
                    'totalcost'    => $oldProduct->cost * $newQty,
                    'totalweight'  => $oldProduct->weight * $newQty,
                    'updated_by'   => $actorId,
                ]);

                if ($delta > 0) {
                    Product::where('id', $oldProductId)->decrement('stock', $delta);
                } elseif ($delta < 0) {
                    Product::where('id', $oldProductId)->increment('stock', abs($delta));
                }

                $newProductName = $oldProductName;
                $newSubtotal = $data['price'] * $newQty;

            /**
             * =========================
             * CASE 2: PRODUCT BERUBAH
             * =========================
             */
            } else {

                // catat retur
                $order->returns()->create([
                    'branch_id' => $order->branch_id,
                    'date' => now(),
                    'notes' => 'diubah (item beda)',
                    'product_id' => $oldProduct->id,
                    'name' => $oldProduct->name,
                    'cost' => $oldProduct->cost,
                    'quantity_plus' => 0,
                    'price' => $oldProduct->price,
                    'quantity_mins' => $item->quantity_mins,      
                    'subtotal' => $oldProduct->price * $item->quantity_mins,        
                    'totalweight' => $oldProduct->weight * $item->quantity_mins,         
                    'status' => 'return',        
                    'user_id' => $item->user_id,
                    'created_by' => Auth::user()->id,
                    'updated_by' => Auth::user()->id,
                ]);               

                Product::where('id', $oldProductId)
                    ->increment('stock', $oldQty);

                Product::where('id', $newProductId)
                    ->decrement('stock', $newQty);

                $item->update([
                    'product_id'   => $newProductId,
                    'name'         => $newProduct->name,
                    'cost'         => $newProduct->cost,
                    'price'        => $data['price'],
                    'quantity_mins'=> $newQty,
                    'subtotal'     => $data['price'] * $newQty,
                    'totalcost'    => $newProduct->cost * $newQty,
                    'totalweight'  => $newProduct->weight * $newQty,
                    'updated_by'   => $actorId,
                ]);

                $newProductName = $newProduct->name;
                $newSubtotal = $data['price'] * $newQty;
            }

            /**
             * =====================================================
             * 3. RECALCULATE ORDER
             * =====================================================
             */
            $voucherWarning = $this->recalculate($order);

            /**
             * =====================================================
             * 4. BUAT NOTIFIKASI (SETELAH UPDATE SUKSES)
             * =====================================================
             */
            Notification::create([
                'branch_id' => $branchId,
                'actor_id'  => $actorId,
                'audience'  => 'admin',
                'type'      => 'order_item.updated',
                'notifiable_type' => OrderItem::class,
                'notifiable_id'   => $item->id,
                'data' => [
                    'order_id' => $orderId,
                    'order_code' => $orderCode,
                    'product_before' => $oldProductName,
                    'product_after'  => $newProductName,
                    'qty_before'     => $oldQty,
                    'qty_after'      => $newQty,
                    'subtotal_before'      => $oldSubtotal,
                    'subtotal_after'      => $newSubtotal,
                ],
            ]);

        });

        return $this->itemResponse('Item berhasil diupdate', $voucherWarning);
    }

    public function destroyItem(OrderItem $item)
    {
        if ($item->itemable->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        }      

        if ($item->itemable->status === 'canceled') {
            return back()->with('error', 'Order yang dibatalkan tidak bisa diubah.');
        }
            
        if (Auth::user()->level == null) {
            return back()->with('error', 'Anda tidak berhak menghapus');
        }        

        $order = $item->itemable;

        if (! $order) {
            return back()->with('error', 'Order tidak ditemukan');
        }

        if ($order->items()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu item');
        }

        $voucherWarning = null;

        DB::transaction(function () use ($item, $order, &$voucherWarning) {

            /**
             * =====================================================
             * 1. SIMPAN DATA UNTUK NOTIFIKASI (SEBELUM DELETE)
             * =====================================================
             */
            $productName = $item->product->name ?? '-';
            $qty         = $item->quantity_mins;
            $subtotal         = $item->subtotal;
            $orderId     = $order->id;
            $orderCode     = $order->code;
            $branchId    = Auth::user()->branch_id;
            $actorId     = Auth::id();

            /**
             * =====================================================
             * 2. LOGIKA LAMA ANDA (TIDAK DIUBAH)
             * =====================================================
             */

            // catat retur
            $order->returns()->create([
                'branch_id' => $order->branch_id,
                'date' => now(),
                'notes' => 'dihapus',
                'product_id' => $item->product->id,
                'name' => $item->name,
                'cost' => $item->cost,
                'quantity_plus' => $item->quantity_plus,
                'price' => $item->price,
                'quantity_mins' => $item->quantity_mins,
                'subtotal' => $item->subtotal,        
                'totalweight' => $item->totalweight,        
                'status' => 'return',        
                'user_id' => $item->user_id,
                'created_by' => Auth::user()->id,
                'updated_by' => Auth::user()->id,
            ]);

            // 🔒 lock product
            $product = Product::where('id', $item->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            // ♻️ kembalikan stok
            Product::where('id', $product->id)
                ->increment('stock', $qty);

            // tandai siapa yang menghapus
            $item->update(['deleted_by' => $actorId]);

            // hapus item
            $item->delete();

            // hitung ulang order
            $voucherWarning = $this->recalculate($order);

            /**
             * =====================================================
             * 3. BUAT NOTIFIKASI (SETELAH DELETE BERHASIL)
             * =====================================================
             */

            Notification::create([
                'branch_id' => $branchId,
                'actor_id'  => $actorId,
                'audience'  => 'admin',
                'type'      => 'order_item.deleted',
                'notifiable_type' => OrderItem::class,
                'notifiable_id'   => $item->id,
                'data' => [
                    'order_id' => $orderId,
                    'order_code' => $orderCode,
                    'product'  => $productName,
                    'qty'      => $qty,
                    'subtotal'      => $subtotal,
                ],
            ]);

        });

        return $this->itemResponse('Item berhasil dihapus', $voucherWarning);
    }

    /**
     * Kembalikan satu pesan saja.
     * Bila voucher dilepas, gabungkan pesan sukses dengan alasan pelepasan.
     */
    private function itemResponse(string $success, ?string $voucherWarning)
    {
        if ($voucherWarning) {
            return back()->with('error', $success.'. '.$voucherWarning);
        }

        return back()->with('success', $success);
    }


    /**
     * Pasang voucher ke pesanan. Potongan dihitung dari subtotal pesanan.
     */
    public function applyVoucher(Request $request, Order $order)
    {
        if ((int) $order->branch_id !== (int) Auth::user()->branch_id) {
            abort(403);
        }

        if ($order->status === 'canceled') {
            return back()->with('error', 'Order yang dibatalkan tidak bisa memakai voucher.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($order, $data) {

            $voucher = Voucher::requireUsable(
                $data['code'],
                (float) $order->sub_total,
                $order->branch_id,
                true
            );

            $manualDiscount = max(0, (float) $order->discount - (float) $order->voucher_discount);

            // Lepas voucher lama dulu (kalau ada).
            $this->releaseVoucher($order);

            $voucherDiscount = $voucher->calculateDiscount((float) $order->sub_total);

            $order->update([
                'voucher_id'       => $voucher->id,
                'voucher_code'     => $voucher->code,
                'voucher_discount' => $voucherDiscount,
                'discount'         => $manualDiscount + $voucherDiscount,
                'updated_by'       => Auth::id(),
            ]);

            $voucher->incrementUsage();

            // Catat riwayat pemakaian voucher.
            VoucherUsage::record($order, $voucher, $voucherDiscount);

            $this->recalculate($order);
        });

        return back()->with('success', 'Voucher berhasil dipasang');
    }

    /**
     * Lepas voucher dari pesanan.
     */
    public function removeVoucher(Order $order)
    {
        if ((int) $order->branch_id !== (int) Auth::user()->branch_id) {
            abort(403);
        }

        DB::transaction(function () use ($order) {
            $this->releaseVoucher($order);

            $order->update(['updated_by' => Auth::id()]);

            $this->recalculate($order);
        });

        return back()->with('success', 'Voucher dilepas dari pesanan');
    }

    /**
     * Lepas voucher lama dan kurangi hitungan pemakaiannya.
     */
    private function releaseVoucher(Order $order): void
    {
        if (! $order->voucher_id) {
            return;
        }

        $voucher = Voucher::withTrashed()->find($order->voucher_id);
        $voucher?->releaseUsage();

        // Tandai riwayat pemakaian sebagai dilepas.
        VoucherUsage::releaseFor($order);

        $order->update([
            'voucher_id'       => null,
            'voucher_code'     => null,
            'voucher_discount' => 0,
            'discount'         => max(0, (float) $order->discount - (float) $order->voucher_discount),
        ]);

        $order->refresh();
    }

    public function biayaLain(Request $request, Order $order)
    {
        if ($order->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        } 
                 
        // Validasi nilai angka (boleh 0)
        $data = $request->validate([
            'discount' => ['required', 'numeric', 'min:0'],
            'charge'   => ['required', 'numeric', 'min:0'],
            'tax'      => ['required', 'numeric', 'min:0'],
        ]);

        // Diskon manual ditambah diskon voucher yang sedang terpasang.
        $order->update([
            'discount' => (float) $data['discount'] + (float) $order->voucher_discount,
            'charge'   => $data['charge'],
            'tax'      => $data['tax'],
            'updated_by' => Auth::id(),
        ]);

        // Jika grand_total dihitung manual, tinggal panggil helper:
        if (method_exists($order, 'hitungTotal')) {
            $order->hitungTotal(); // opsional
        }

        $this->recalculate($order);

        return back()->with('success', 'Biaya lain berhasil diperbarui.');
    
    }

    // ============================
    // CREATE PAYMENT
    // ============================
    public function storePayment(Request $request, Order $order)
    {
        if ($order->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        }         

        $data = $request->validate([
            'payment_method' => 'required|string',
            'nominal_plus' => 'nullable|numeric|min:0',
            'date' => 'required|date',
        ]);

        DB::transaction(function () use ($data, $order) {

            $data['nominal'] = $data['nominal_plus'];
            $data['mutation_type'] = 'Penjualan';
            $data['user_id'] = $order->user_id;
            $data['branch_id'] = Auth::user()->branch_id;
            $data['created_by'] = Auth::id();
            $data['currency'] = 'IDR';
            $data['debit_akun'] = $this->resolveAkunCashBank($data['payment_method']);
            $data['kredit_akun'] = 'NR-DB Piutang Penjualan';

            $payment = $order->payments()->create($data);

            // 🔁 hitung dulu summary (ini set nominal FINAL)
            $this->updateOrderPaymentSummary($order);

            $payment->refresh();

            // 💰 apply saldo pakai nominal FINAL
            $this->applyPaymentMutation($payment);

        });

        if ($order->paid_amount >= $order->grand_total) {
            $order->update([
                'status' => 'delivered',
            ]);

            $order->items()->update([
                'date'   => $order->date,
                'status'   => $order->status,
                'updated_by' => Auth::id(),
            ]);
        }

        return back()->with('success', 'Payment berhasil ditambahkan');
        
    }


    // ============================
    // UPDATE PAYMENT
    // ============================
    public function updatePayment(Request $request, Payment $payment)
    {
        if ((int) $payment->branch_id !== (int) Auth::user()->branch_id) {
            abort(403, 'Payment milik cabang lain.');
        }

        if ($payment->paymentable->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        }   

        if (! $this->canEditOrDeletePayment($payment)) {
            return back()->with('error', 'Hanya payment terakhir atau payment yang terdapat kembalian yang boleh diedit dan hapus.');
        }

        $data = $request->validate([
            'payment_method' => 'required|string',
            'nominal_plus'   => 'nullable|numeric|min:0',
            'date'           => 'required|date',
        ]);

        DB::transaction(function () use ($payment, $data) {

            // 🔒 simpan kondisi LAMA
            $oldNominal    = $payment->nominal;
            $oldDebitAkun  = $payment->debit_akun;
            $oldKreditAkun = $payment->kredit_akun;

            // ♻️ rollback saldo LAMA (PAKAI AKUN LAMA)
            $this->mutateAccountBalance(
                $payment->branch_id,
                $oldDebitAkun,
                $oldNominal,
                'credit'
            );

            $this->mutateAccountBalance(
                $payment->branch_id,
                $oldKreditAkun,
                $oldNominal,
                'debit'
            );

            // ✏️ update data payment
            $payment->update([
                'payment_method' => $data['payment_method'],
                'nominal_plus'   => $data['nominal_plus'],
                'debit_akun'     => $this->resolveAkunCashBank($data['payment_method']),
                'date'           => $data['date'],
                'updated_by'     => Auth::id(),
            ]);

            // 🔁 HITUNG ULANG SUMMARY (SET nominal FINAL)
            $order = $payment->paymentable;
            $this->updateOrderPaymentSummary($order);

            // 🔄 refresh agar nominal FINAL kebaca
            $payment->refresh();

            // 💰 APPLY saldo BARU (PAKAI AKUN BARU)
            $this->applyPaymentMutation($payment);

            Notification::create([
                'branch_id' => $order->branch_id,
                'actor_id'  => Auth::user()->id,
                'audience'  => 'admin',
                'type'      => 'payment.updated',
                'notifiable_type' => Payment::class,
                'notifiable_id'   => $payment->id,
                'data' => [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'nominal_before'     => $oldNominal,
                    'nominal_after'      => $payment->nominal_plus,
                ],
            ]);            
        });

        return back()->with('success', 'Payment berhasil diupdate');
                
    }

    // ============================
    // DELETE PAYMENT
    // ============================
    public function destroyPayment(Payment $payment)
    {
        if ((int) $payment->branch_id !== (int) Auth::user()->branch_id) {
            abort(403, 'Payment milik cabang lain.');
        }

        if ($payment->paymentable->user_id == Auth::user()->id) {
            return back()->with('error', 'Tidak bisa edit milik sendiri.');
        }       

        $order = $payment->paymentable;

        if (Auth::user()->level == null) {
            return back()->with('error', 'Anda tidak berhak menghapus');
        }

        if (! $this->canEditOrDeletePayment($payment)) {
            return back()->with('error', 'Hanya payment terakhir atau payment yang terdapat kembalian yang boleh diedit dan hapus.');
        }

        if (! $order) {
            return back()->with('error', 'Order tidak ditemukan');
        }

        $jumlahPenjualan = $order->payments()
            ->where('mutation_type', 'Penjualan')
            ->count();

        if ($jumlahPenjualan <= 1) {
            return back()->with('error', 'Minimal harus ada satu payment');
        }

        DB::transaction(function () use ($payment, $order) {

            $nominalDeleted = $payment->nominal;

            if ($order->change_amount > 0) {

                $nominalRollback = $payment->where('mutation_type', 'Penjualan')
                    ->orderBy('date')
                    ->orderBy('id')
                    ->get()
                    ->last()->nominal
                ;

                // rollback debit
                $this->mutateAccountBalance(
                    $payment->branch_id,
                    $payment->debit_akun,
                    $nominalRollback,
                    'credit'
                );

                // rollback kredit
                $this->mutateAccountBalance(
                    $payment->branch_id,
                    $payment->kredit_akun,
                    $nominalRollback,
                    'debit'
                );
            } else {

                $this->rollbackPaymentMutation($payment);
            }

            // 🗑 soft delete payment
            $payment->update(['deleted_by' => Auth::id()]);
            $payment->delete();

            // 🔄 update summary
            $this->updateOrderPaymentSummary($order);

            Notification::create([
                'branch_id' => $order->branch_id,
                'actor_id'  => Auth::user()->id,
                'audience'  => 'admin',
                'type'      => 'payment.deleted',
                'notifiable_type' => Payment::class,
                'notifiable_id'   => $payment->id,
                'data' => [
                    'order_id' => $order->id,
                    'order_code' => $order->code,
                    'nominal'     => $nominalDeleted,
                ],
            ]);
        });

        return back()->with('success', 'Payment berhasil dihapus');
                    
    }



    ////////// RECALCULATE HELPERS //////////

    private function recalculate(Order $order): ?string
    {
            $kembalianSebelumnya = (float) $order->change_amount;
            $gtSebelumnya = (float) $order->grand_total;

            // 🔢 hitung ulang order
            $subTotal = (float) $order->items()->sum('subtotal');
            $totalCost = $order->items()->sum('totalcost');

            // 🎟️ hitung ulang potongan voucher dari subtotal baru
            $voucherWarning = $this->syncVoucher($order, $subTotal);

            $order->update([
                'sub_total' => $subTotal,
                'grand_total' => $subTotal
                    - $order->discount
                    + $order->charge
                    + $order->tax,
            ]);

            // 🔄 STOK TERJUAL
            $stokPayment = $order->payments()
                ->where('mutation_type', 'Stok Terjual')
                ->first();

            if ($stokPayment) {
                $this->updatePaymentNominalSafely($stokPayment, $totalCost);
            }

            // 🔄 PIUTANG PENJUALAN
            $piutangPayment = $order->payments()
                ->where('mutation_type', 'Piutang Penjualan')
                ->first();

            if ($piutangPayment) {
                $this->updatePaymentNominalSafely(
                    $piutangPayment,
                    $order->grand_total
                );
            }           
                    
            // 🔁 terakhir: cash, kembalian, dll
            $this->updateOrderPaymentSummary($order);


            if ($kembalianSebelumnya > 0 || $order->change_amount > 0) {
                if ($order->grand_total < $gtSebelumnya) {
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        $order->payments()->where('mutation_type', 'Penjualan')->get()->sortBy('date')->last()->debit_akun,
                        abs($kembalianSebelumnya - $order->change_amount),
                        'credit'
                        );
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        'NR-DB Piutang Penjualan',
                        abs($kembalianSebelumnya - $order->change_amount),
                        'debit'
                        );
                } 
                if ($order->grand_total > $gtSebelumnya) {
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        $order->payments()->where('mutation_type', 'Penjualan')->get()->sortBy('date')->last()->debit_akun,
                        abs($kembalianSebelumnya - $order->change_amount),
                        'debit'
                        );
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        'NR-DB Piutang Penjualan',
                        abs($kembalianSebelumnya - $order->change_amount),
                        'credit'
                        );
                } 
            }

            if ($order->change_amount <= 0) {
                if ($kembalianSebelumnya > 0) {
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        $order->payments()->where('mutation_type', 'Penjualan')->get()->sortBy('date')->last()->debit_akun,
                        abs($order->grand_total - $order->paid_amount),
                        'credit'
                        );
                    $this->mutateAccountBalance(
                        $order->branch_id,
                        'NR-DB Piutang Penjualan',
                        abs($order->grand_total - $order->paid_amount),
                        'debit'
                        );
                }            
            } 
            
            return $voucherWarning;
    }

    /**
     * Hitung ulang potongan voucher dari subtotal baru.
     * Voucher dilepas bila subtotal baru tidak lagi memenuhi syarat.
     * Kembalikan pesan peringatan, atau null bila voucher tetap terpasang.
     */
    private function syncVoucher(Order $order, float $subTotal): ?string
    {
        if (! $order->voucher_id) {
            return null;
        }

        $manualDiscount = max(0, (float) $order->discount - (float) $order->voucher_discount);
        $voucher = Voucher::withTrashed()->find($order->voucher_id);

        $reason = (! $voucher || $voucher->trashed())
            ? 'Voucher sudah dihapus atau tidak ditemukan.'
            : $voucher->invalidReason($subTotal, $order->branch_id);

        if ($reason) {
            $voucherCode = $order->voucher_code;

            // releaseVoucher() sudah mengembalikan diskon manual saja.
            $this->releaseVoucher($order);
            $order->update(['updated_by' => Auth::id()]);

            return 'Voucher '.$voucherCode.' dilepas: '.$reason;
        }

        $voucherDiscount = $voucher->calculateDiscount($subTotal);

        $order->update([
            'voucher_discount' => $voucherDiscount,
            'discount'         => $manualDiscount + $voucherDiscount,
        ]);

        VoucherUsage::updateDiscount($order, $voucherDiscount);

        return null;
    }


    private function updateOrderPaymentSummary(Order $order)
    {
        // ======================
        // AMBIL PAYMENT PENJUALAN
        // ======================
        $payments = $order->payments()
            ->where('mutation_type', 'Penjualan')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            return;
        }

        // ======================
        // HITUNG TOTAL BAYAR
        // ======================
        $totalPaid = $payments->sum(fn ($p) => $p->nominal_plus);
        $changeAmount = $totalPaid - $order->grand_total;

        $order->update([
            'paid_amount'   => $totalPaid,
            'change_amount' => $changeAmount,
        ]);

        // ======================
        // RESET PAYMENT PENJUALAN
        // ======================
        foreach ($payments as $payment) {
            $payment->update([
                'nominal_mins' => 0,
                'nominal'      => $payment->nominal_plus,
            ]);
        }

        // ======================
        // HAPUS KEMBALIAN LAMA
        // ======================
        $refunds = $order->payments()
            ->where('mutation_type', 'Kembalian')
            ->get();

        foreach ($refunds as $refund) {
            $refund->update(['deleted_by' => Auth::id()]);
            $refund->delete();
        }

        // ======================
        // APPLY KEMBALIAN
        // ======================
        if ($changeAmount > 0) {

            // ⬅️ payment pembelian terakhir yang sah
            $target = $payments
                ->sortBy(fn ($p) => [$p->updated_at, $p->id])
                ->last();

            if (!$target) {
                return;
            }

            // 1️⃣ potong payment target
            $target->update([
                'nominal_mins' => $changeAmount,
                'nominal'      => $target->nominal_plus - $changeAmount,
            ]);

            // 2️⃣ buat jurnal kembalian
            $refund = $order->payments()->create([
                'mutation_type'  => 'Kembalian',
                'currency'       => 'IDR',
                'payment_method' => $target->payment_method,

                'debit_akun'     => 'NR-DB Piutang Penjualan',
                'kredit_akun'    => $target->debit_akun,

                'nominal'        => $changeAmount,

                'user_id'        => $order->user_id,
                'created_by'     => Auth::id(),
                'updated_by'     => Auth::id(),
                'branch_id'      => $order->branch_id,
                'date'           => $target->date,
            ]);

            // $payment->refresh();
            // 3️⃣ apply saldo
            // rollback debit

            // $this->mutateAccountBalance(
            //     $refund->branch_id,
            //     $refund->kredit_akun,
            //     $target->nominal - $target->nominal,
            //     'debit'
            // );

        }

    }

    private function canEditOrDeletePayment(Payment $payment): bool
    {
        $payments = $payment->paymentable
            ->payments()
            ->where('mutation_type', 'Penjualan')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        // 1. Jika payment ini memiliki nominal_mins != 0 → BOLEH
        if ($payment->nominal_mins != 0) {
            return true;
        }

        // 2. Cek apakah ada payment lain yang punya nominal_mins != 0
        $hasNominalMins = $payments->contains(fn ($p) => $p->nominal_mins != 0);

        // Jika ADA nominal_mins (tapi bukan payment ini), maka payment ini TIDAK BOLEH
        if ($hasNominalMins) {
            return false;
        }

        // 3. Jika SEMUA nominal_mins = 0 → hanya last payment yang boleh
        $lastPayment = $payments->last();

        return $lastPayment && $lastPayment->id === $payment->id;
    }




    ////////////// ACCOUNT BALANCE HELPERS //////////

    private function resolveAkunCashBank(string $paymentMethod): string
    {
        return 'NR-DB CASH / BANK (' . strtoupper($paymentMethod) . ')';
    }

    private function updatePaymentNominalSafely(Payment $payment, float $newNominal)
    {
        if ($payment->nominal == $newNominal) {
            return;
        }

        // rollback saldo lama
        $this->rollbackPaymentMutation($payment);

        // update nominal
        $payment->update([
            'nominal' => $newNominal,
        ]);

        $payment->refresh();

        // apply saldo baru
        $this->applyPaymentMutation($payment);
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

    private function rollbackPaymentMutation(Payment $payment)
    {
        // rollback debit
        $this->mutateAccountBalance(
            $payment->branch_id,
            $payment->debit_akun,
            $payment->nominal,
            'credit'
        );

        // rollback kredit
        $this->mutateAccountBalance(
            $payment->branch_id,
            $payment->kredit_akun,
            $payment->nominal,
            'debit'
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

    public function print(Order $order)
    {
        $order->load(['user', 'items.product']);

        // ✅ Generate barcode SVG
        $generator = new BarcodeGeneratorSVG();
        $barcodeSvg = $generator->getBarcode(
            $order->code, 
            $generator::TYPE_CODE_128,
            2,  // lebar bar
            40  // tinggi bar
        );

        // ✅ QR Code
        $renderer = new ImageRenderer(
            new RendererStyle(150),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($order->code);

        return Inertia::render('Penjualan/Print', [
            'order'      => $order,
            'barcodeSvg' => $barcodeSvg, 
            'qrSvg'      => $qrSvg,
        ])->withViewData(['layout' => false]);
    } 

}