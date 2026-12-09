<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();

            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            // percent | fixed
            $table->string('type')->default('fixed');
            $table->decimal('value', 12, 2)->default(0);
            $table->decimal('min_purchase', 12, 2)->default(0);
            // 0 = tanpa batas maksimal
            $table->decimal('max_discount', 12, 2)->default(0);

            // null / 0 = tanpa batas pemakaian
            $table->integer('quota')->nullable();
            $table->integer('used_count')->default(0);

            $table->datetime('start_date')->nullable();
            $table->datetime('end_date')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('branch_id')->references('id')->on('branches');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('deleted_by')->references('id')->on('users');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'is_active'], 'idx_vouchers_branch_active');
            $table->index(['start_date', 'end_date'], 'idx_vouchers_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
