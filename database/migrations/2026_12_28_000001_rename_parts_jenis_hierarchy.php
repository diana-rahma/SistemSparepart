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
        if (! Schema::hasColumn('parts', 'jenis')) {
            return;
        }

        Schema::table('parts', function (Blueprint $table) {
            $table->string('jenis', 20)->nullable()->default(null)->change();
        });

        DB::statement("UPDATE parts SET jenis = CASE jenis WHEN 'part' THEN 'komponen' WHEN 'sub_part' THEN 'sub_komponen' WHEN 'komponen' THEN 'part' ELSE jenis END");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('parts', 'jenis')) {
            return;
        }

        DB::statement("UPDATE parts SET jenis = CASE jenis WHEN 'komponen' THEN 'part' WHEN 'sub_komponen' THEN 'sub_part' WHEN 'part' THEN 'komponen' ELSE jenis END");

        Schema::table('parts', function (Blueprint $table) {
            $table->string('jenis', 10)->nullable()->default(null)->change();
        });
    }
};
