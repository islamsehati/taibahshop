<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Voucher extends Model
{
    use SoftDeletes;

    // tipe voucher
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'code',
        'name',
        'description',

        'type',
        'value',
        'min_purchase',
        'max_discount',

        'quota',
        'used_count',

        'start_date',
        'end_date',
        'is_active',

        'branch_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'type' => 'string',
        'value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'quota' => 'integer',
        'used_count' => 'integer',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function userCre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function userUpd(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Voucher aktif dan masih dalam periode berlaku.
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $now);
            });
    }

    /**
     * Voucher untuk satu cabang, atau voucher global (branch_id null).
     */
    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->where(function (Builder $q) use ($branchId) {
            $q->whereNull('branch_id');

            if ($branchId) {
                $q->orWhere('branch_id', $branchId);
            }
        });
    }

    public function isExpired(): bool
    {
        return $this->end_date !== null && $this->end_date->isPast();
    }

    public function isNotStarted(): bool
    {
        return $this->start_date !== null && $this->start_date->isFuture();
    }

    public function isQuotaReached(): bool
    {
        return $this->quota !== null && $this->quota > 0 && $this->used_count >= $this->quota;
    }

    /**
     * Alasan voucher tidak bisa dipakai. Null berarti voucher bisa dipakai.
     */
    public function invalidReason(float $subtotal = 0, ?int $branchId = null): ?string
    {
        if (! $this->is_active) {
            return 'Voucher tidak aktif.';
        }

        if ($this->isNotStarted()) {
            return 'Voucher belum berlaku.';
        }

        if ($this->isExpired()) {
            return 'Voucher sudah kedaluwarsa.';
        }

        if ($this->isQuotaReached()) {
            return 'Kuota voucher sudah habis.';
        }

        if ($this->branch_id !== null && $branchId !== null && (int) $this->branch_id !== (int) $branchId) {
            return 'Voucher tidak berlaku di cabang ini.';
        }

        if (floatval($subtotal) < floatval($this->min_purchase)) {
            return 'Minimal belanja Rp '.number_format((float) $this->min_purchase, 0, ',', '.');
        }

        return null;
    }

    /**
     * Hitung nominal potongan dari subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        $subtotal = max(0, $subtotal);

        if ($this->type === self::TYPE_PERCENT) {
            $discount = $subtotal * (floatval($this->value) / 100);
        } else {
            $discount = (float) $this->value;
        }

        if (floatval($this->max_discount) > 0) {
            $discount = min($discount, floatval($this->max_discount));
        }

        return round(min($discount, $subtotal), 2);
    }

    /**
     * Tambah hitungan pemakaian voucher.
     */
    public function incrementUsage(): void
    {
        $this->increment('used_count');
    }

    /**
     * Cari voucher berdasarkan kode. Null jika tidak ada.
     */
    public static function findByCode(string $code, bool $lock = false): ?self
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            return null;
        }

        $query = static::withTrashed()->whereRaw('UPPER(code) = ?', [$code]);

        // Kunci baris supaya dua kasir tidak memakai kuota terakhir bersamaan.
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Ambil voucher yang boleh dipakai. Gagal dengan pesan validasi bila tidak bisa.
     * Set $lock = true hanya di dalam DB::transaction(), supaya baris voucher terkunci.
     */
    public static function requireUsable(string $code, float $subtotal, ?int $branchId = null, bool $lock = false): self
    {
        $voucher = static::findByCode($code, $lock);

        if (! $voucher || $voucher->trashed()) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher tidak ditemukan.',
            ]);
        }

        if ($reason = $voucher->invalidReason($subtotal, $branchId)) {
            throw ValidationException::withMessages([
                'voucher_code' => $reason,
            ]);
        }

        return $voucher;
    }

    /**
     * Kurangi hitungan pemakaian voucher.
     */
    public function releaseUsage(): void
    {
        if ($this->used_count > 0) {
            $this->decrement('used_count');
        }
    }
}
