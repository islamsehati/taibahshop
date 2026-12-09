<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Satu baris = satu pemakaian voucher pada satu pesanan.
 * Baris tidak dihapus. Saat voucher dilepas, hanya released_at diisi.
 */
class VoucherUsage extends Model
{
    protected $fillable = [
        'voucher_id',
        'voucher_code',
        'order_id',
        'order_code',
        'user_id',
        'user_alias',
        'branch_id',
        'sub_total',
        'discount_amount',
        'released_at',
        'released_reason',
        'created_by',
    ];

    protected $casts = [
        'sub_total' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'released_at' => 'datetime',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function userCre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Catat voucher yang baru dipasang ke pesanan.
     */
    public static function record(Order $order, Voucher $voucher, float $discount): self
    {
        return static::create([
            'voucher_id' => $voucher->id,
            'voucher_code' => $voucher->code,
            'order_id' => $order->id,
            'order_code' => $order->code,
            'user_id' => $order->user_id,
            'user_alias' => $order->user_alias,
            'branch_id' => $order->branch_id,
            'sub_total' => (float) $order->sub_total,
            'discount_amount' => $discount,
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Potongan voucher berubah karena subtotal berubah. Perbarui baris yang masih aktif.
     */
    public static function updateDiscount(Order $order, float $discount): void
    {
        static::where('order_id', $order->id)
            ->whereNull('released_at')
            ->update([
                'sub_total' => (float) $order->sub_total,
                'discount_amount' => $discount,
            ]);
    }

    /**
     * Tandai pemakaian voucher sebagai dilepas. Kuota sudah dikembalikan oleh model Voucher.
     */
    public static function releaseFor(Order $order, ?string $reason = null): void
    {
        static::where('order_id', $order->id)
            ->whereNull('released_at')
            ->update([
                'released_at' => now(),
                'released_reason' => $reason,
            ]);
    }
}
