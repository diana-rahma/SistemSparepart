<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sparepart_part', 'unit')) {
            return;
        }

        DB::table('sparepart_part')
            ->whereNull('unit')
            ->update(['unit' => 'pcs']);

        Schema::table('sparepart_part', function (Blueprint $table) {
            $table->string('unit', 20)->default('pcs')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('sparepart_part', 'unit')) {
            return;
        }

        Schema::table('sparepart_part', function (Blueprint $table) {
            $table->string('unit', 20)->nullable()->change();
        });
    }
};
