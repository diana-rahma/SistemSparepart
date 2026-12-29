<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('sparepart_part')
            ->whereRaw('LOWER(unit) = ?', ['pcs/bogie'])
            ->update(['unit' => 'pcs', 'satuan_per' => 'bogie']);

        DB::table('sparepart_part')
            ->whereRaw('LOWER(unit) = ?', ['set/bogie'])
            ->update(['unit' => 'set', 'satuan_per' => 'bogie']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('sparepart_part')
            ->where('unit', 'pcs')
            ->where('satuan_per', 'bogie')
            ->update(['unit' => 'pcs/bogie', 'satuan_per' => null]);

        DB::table('sparepart_part')
            ->where('unit', 'set')
            ->where('satuan_per', 'bogie')
            ->update(['unit' => 'set/bogie', 'satuan_per' => null]);
    }
};
