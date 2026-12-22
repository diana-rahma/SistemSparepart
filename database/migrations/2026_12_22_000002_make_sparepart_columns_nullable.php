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
        Schema::table('sparepart', function (Blueprint $table) {
            $table->string('nama_sparepart')->nullable()->change();
            $table->string('gambar')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sparepart', function (Blueprint $table) {
            $table->string('nama_sparepart')->nullable(false)->change();
            $table->string('gambar')->nullable(false)->change();
        });
    }
};
