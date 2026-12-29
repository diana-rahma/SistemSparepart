<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class SparepartPart extends Model
{
    public const UNIT_DASAR = [
        'pcs' => 'PCS',
        'set' => 'SET',
    ];

    public const SATUAN_PER = [
        'kereta' => 'Kereta',
        'car' => 'Car',
        'box' => 'Box',
        'unit' => 'Unit',
        'unit_ac' => 'Unit AC',
        'modul' => 'Modul',
        'set' => 'Set',
    ];

    protected $table = 'sparepart_part';

    protected $fillable = [
        'sparepart_id',
        'part_id',
        'nomor_referensi',
        'jumlah',
        'unit',
        'satuan_per',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'unit' => 'string',
        'satuan_per' => 'string',
    ];

    public function getUnitLabelAttribute(): ?string
    {
        if ($this->unit === null || $this->unit === '') {
            return null;
        }

        $base = self::UNIT_DASAR[$this->unit] ?? strtoupper($this->unit);

        if ($this->satuan_per !== null && $this->satuan_per !== '') {
            $per = self::SATUAN_PER[$this->satuan_per] ?? $this->satuan_per;

            return "{$base}/{$per}";
        }

        return $base;
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'sparepart_id');
    }

    public function part()
    {
        return $this->belongsTo(Parts::class, 'part_id');
    }

    public function penanda()
    {
        return $this->hasMany(SparepartPartPenanda::class, 'sparepart_part_id');
    }
}
