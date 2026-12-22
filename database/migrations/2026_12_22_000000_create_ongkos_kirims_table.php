<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ongkos_kirims', function (Blueprint $table) {
            $table->id();

            $table->string('village_code', 20)->unique();
            $table->string('village_name');
            $table->string('district_code', 20)->nullable();
            $table->string('district_name');
            $table->string('city_code', 20)->nullable();
            $table->string('city_name');

            // Radius / jarak dari Desa Gringsing (km)
            $table->decimal('radius', 6, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);

            $table->timestamps();

            $table->index(['city_name', 'district_name'], 'idx_ongkos_kirim_wilayah');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ongkos_kirims');
    }
};
