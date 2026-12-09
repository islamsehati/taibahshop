<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->string('voucher_code', 50);

            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('order_code')->nullable();

            // Pelanggan pemakai voucher.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_alias')->nullable();

            $table->unsignedBigInteger('branch_id')->nullable();

            $table->decimal('sub_total', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);

            // Terisi saat voucher dilepas (batal, hapus item, refund).
            $table->timestamp('released_at')->nullable();
            $table->string('released_reason')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

            $table->index(['voucher_id', 'released_at'], 'idx_voucher_usages_voucher');
            $table->index(['order_id'], 'idx_voucher_usages_order');
            $table->index(['branch_id', 'created_at'], 'idx_voucher_usages_branch');
            $table->index(['user_id'], 'idx_voucher_usages_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
    }
};
