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
        'box' => 'Box',
        'unit' => 'Unit',
        'modul' => 'Modul',
        'set' => 'Set',
        'bogie' => 'Bogie',
    ];

    /**
     * Kombinasi UNIT_DASAR × SATUAN_PER yang tidak diizinkan.
     *
     * @var array<int, array{unit: string, satuan_per: string}>
     */
    public const KOMBINASI_DIKECUALIKAN = [
        ['unit' => 'set', 'satuan_per' => 'set'],
    ];

    /**
     * Kombinasi unit tambahan yang tidak mengikuti perkalian UNIT_DASAR × SATUAN_PER.
     *
     * @var array<int, array{unit: string, satuan_per: string, label: string}>
     */
    public const KOMBINASI_KHUSUS = [
        ['unit' => 'car', 'satuan_per' => 'bogie', 'label' => 'Car/Bogie'],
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

    /**
     * Daftar opsi dropdown unit tunggal (nilai "unit" atau "unit|satuan_per").
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function unitOptions(): array
    {
        $options = [['value' => '', 'label' => '-- Tanpa unit --']];

        foreach (self::UNIT_DASAR as $unitKey => $unitLabel) {
            $options[] = ['value' => $unitKey, 'label' => $unitLabel];
        }

        foreach (self::UNIT_DASAR as $unitKey => $unitLabel) {
            foreach (self::SATUAN_PER as $perKey => $perLabel) {
                if (self::isExcludedUnitCombo($unitKey, $perKey)) {
                    continue;
                }

                $options[] = ['value' => "{$unitKey}|{$perKey}", 'label' => "{$unitLabel}/{$perLabel}"];
            }
        }

        foreach (self::KOMBINASI_KHUSUS as $combo) {
            $options[] = [
                'value' => "{$combo['unit']}|{$combo['satuan_per']}",
                'label' => $combo['label'],
            ];
        }

        return $options;
    }

    public static function isValidUnitCombo(?string $unit, ?string $satuanPer): bool
    {
        if ($unit === null || $unit === '') {
            return $satuanPer === null || $satuanPer === '';
        }

        if (array_key_exists($unit, self::UNIT_DASAR)) {
            if ($satuanPer === null || $satuanPer === '') {
                return true;
            }

            return array_key_exists($satuanPer, self::SATUAN_PER)
                && ! self::isExcludedUnitCombo($unit, $satuanPer);
        }

        foreach (self::KOMBINASI_KHUSUS as $combo) {
            if ($combo['unit'] === $unit && $combo['satuan_per'] === $satuanPer) {
                return true;
            }
        }

        return false;
    }

    private static function isExcludedUnitCombo(string $unit, string $satuanPer): bool
    {
        foreach (self::KOMBINASI_DIKECUALIKAN as $excluded) {
            if ($excluded['unit'] === $unit && $excluded['satuan_per'] === $satuanPer) {
                return true;
            }
        }

        return false;
    }

    public function getUnitLabelAttribute(): ?string
    {
        if ($this->unit === null || $this->unit === '') {
            return null;
        }

        foreach (self::KOMBINASI_KHUSUS as $combo) {
            if ($combo['unit'] === $this->unit && $combo['satuan_per'] === $this->satuan_per) {
                return $combo['label'];
            }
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
