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
        if (! Schema::hasColumn('parts', 'jenis')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->string('jenis', 10)->nullable()->default('part')->index();
            });
        }

        if (! Schema::hasColumn('sparepart', 'part_id')) {
            Schema::table('sparepart', function (Blueprint $table) {
                $table->foreignId('part_id')
                    ->nullable()
                    ->unique()
                    ->constrained('parts')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sparepart', 'part_id')) {
            Schema::table('sparepart', function (Blueprint $table) {
                $table->dropForeign(['part_id']);
                $table->dropUnique(['part_id']);
                $table->dropColumn('part_id');
            });
        }

        if (Schema::hasColumn('parts', 'jenis')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->dropIndex(['jenis']);
                $table->dropColumn('jenis');
            });
        }
    }
};
