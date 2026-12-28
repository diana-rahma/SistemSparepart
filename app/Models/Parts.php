<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parts extends Model
{
    public const ISI_RINCIAN = [
        'komponen' => 'sub_komponen',
        'sub_komponen' => 'part',
    ];

    protected $table = 'parts';

    protected $fillable = [
        'nama_parts',
        'kode_parts',
        'nama_part',
        'kode_part',
        'deskripsi',
        'jenis',
    ];

    public function getJenisAttribute($value): string
    {
        return $value ?? 'komponen';
    }

    public function jenisIsiRincian(): ?string
    {
        return self::ISI_RINCIAN[$this->jenis] ?? null;
    }

    public function alasanJenisTidakBolehDiubah(?string $jenisBaru): ?string
    {
        $jenisEfektifLama = $this->jenis;
        $jenisEfektifBaru = ($jenisBaru === null || $jenisBaru === '') ? 'komponen' : $jenisBaru;

        if ($jenisEfektifBaru === $jenisEfektifLama) {
            return null;
        }

        if ($this->sparepartParts()->exists()) {
            return 'Jenis tidak dapat diubah karena data ini sudah digunakan sebagai isi pada mapping sparepart lain.';
        }

        if ($this->rincian()->whereHas('sparepartParts')->exists()) {
            return 'Jenis tidak dapat diubah karena rincian data ini sudah memiliki mapping di dalamnya.';
        }

        if (
            $jenisEfektifBaru === 'part'
            && $this->rincian()->whereNotNull('gambar')->where('gambar', '!=', '')->exists()
        ) {
            return 'Jenis tidak dapat diubah menjadi part karena data ini sudah memiliki rincian bergambar.';
        }

        return null;
    }

    public function scopeJenisKomponen($query)
    {
        return $query->where(function ($q) {
            $q->where('jenis', 'komponen')
                ->orWhereNull('jenis');
        });
    }

    public function scopeJenisSubKomponen($query)
    {
        return $query->where('jenis', 'sub_komponen');
    }

    public function scopeJenisPart($query)
    {
        return $query->where('jenis', 'part');
    }

    public function getNamaPartAttribute()
    {
        return $this->attributes['nama_parts'] ?? $this->attributes['nama_part'] ?? null;
    }

    public function getKodePartAttribute()
    {
        return $this->attributes['kode_parts'] ?? $this->attributes['kode_part'] ?? null;
    }

    public function parts() {
        return $this->hasMany(Parts::class, 'id_part');
    }

    public function stok()
    {
        return $this->hasOne(Stok::class, 'part_id');
    }

    public function sparepartParts()
    {
        return $this->hasMany(SparepartPart::class, 'part_id');
    }

    public function rincian()
    {
        return $this->hasOne(Sparepart::class, 'part_id');
    }
}
