<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('carts');
    }

    public function down(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('session_id')->nullable()->index();
            $table->string('key')->index();
            $table->unsignedBigInteger('sparepart_id')->nullable();
            $table->string('sparepart_nama')->nullable();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('ref')->nullable();
            $table->string('kode_part')->nullable();
            $table->string('nama_part')->nullable();
            $table->integer('jumlah')->default(1);
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->integer('stok_tersedia')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('session_id')->nullable()->index();
            $table->string('status')->default('Menunggu Konfirmasi');
            $table->integer('total_types')->default(0);
            $table->integer('total_items')->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->unsignedBigInteger('sparepart_id')->nullable();
            $table->string('sparepart_nama')->nullable();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('ref')->nullable();
            $table->string('kode_part')->nullable();
            $table->string('nama_part')->nullable();
            $table->integer('jumlah')->default(1);
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();
        });
    }
};
