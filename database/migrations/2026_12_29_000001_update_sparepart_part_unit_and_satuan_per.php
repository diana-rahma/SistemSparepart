<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('sparepart_part', 'jumlah')) {
            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->integer('jumlah')->nullable()->change();
            });
        }

        if (Schema::hasColumn('sparepart_part', 'unit')) {
            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->string('unit', 20)->nullable()->default(null)->change();
            });
        }

        if (! Schema::hasColumn('sparepart_part', 'satuan_per')) {
            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->string('satuan_per', 20)->nullable()->after('unit');
            });
        }

        // Normalisasi nilai lama "cart" menjadi "car" pada data tersimpan.
        DB::table('sparepart_part')
            ->whereRaw('LOWER(unit) = ?', ['pcs/cart'])
            ->update(['unit' => 'pcs', 'satuan_per' => 'car']);

        DB::table('sparepart_part')
            ->whereRaw('LOWER(unit) = ?', ['set/cart'])
            ->update(['unit' => 'set', 'satuan_per' => 'car']);

        DB::table('sparepart_part')
            ->whereRaw('LOWER(satuan_per) = ?', ['cart'])
            ->update(['satuan_per' => 'car']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sparepart_part', 'satuan_per')) {
            DB::table('sparepart_part')
                ->where('unit', 'pcs')
                ->where('satuan_per', 'car')
                ->update(['unit' => 'pcs/cart', 'satuan_per' => null]);

            DB::table('sparepart_part')
                ->where('unit', 'set')
                ->where('satuan_per', 'car')
                ->update(['unit' => 'set/cart', 'satuan_per' => null]);

            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->dropColumn('satuan_per');
            });
        }

        if (Schema::hasColumn('sparepart_part', 'unit')) {
            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->string('unit', 20)->default('pcs')->change();
            });
        }

        if (Schema::hasColumn('sparepart_part', 'jumlah')) {
            Schema::table('sparepart_part', function (Blueprint $table) {
                $table->integer('jumlah')->nullable(false)->change();
            });
        }
    }
};
