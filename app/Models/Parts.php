<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parts extends Model
{
    public const ISI_RINCIAN = [
        'part' => 'sub_part',
        'sub_part' => 'komponen',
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
        return $value ?? 'part';
    }

    public function jenisIsiRincian(): ?string
    {
        return self::ISI_RINCIAN[$this->jenis] ?? null;
    }

    public function alasanJenisTidakBolehDiubah(?string $jenisBaru): ?string
    {
        $jenisEfektifLama = $this->jenis;
        $jenisEfektifBaru = ($jenisBaru === null || $jenisBaru === '') ? 'part' : $jenisBaru;

        if ($jenisEfektifBaru === $jenisEfektifLama) {
            return null;
        }

        if ($this->sparepartParts()->exists()) {
            return 'Jenis tidak dapat diubah karena part ini sudah digunakan sebagai isi pada mapping sparepart lain.';
        }

        if ($this->rincian()->whereHas('sparepartParts')->exists()) {
            return 'Jenis tidak dapat diubah karena rincian part ini sudah memiliki mapping part di dalamnya.';
        }

        if (
            $jenisEfektifBaru === 'komponen'
            && $this->rincian()->whereNotNull('gambar')->where('gambar', '!=', '')->exists()
        ) {
            return 'Jenis tidak dapat diubah menjadi komponen karena part ini sudah memiliki rincian bergambar.';
        }

        return null;
    }

    public function scopeJenisPart($query)
    {
        return $query->where(function ($q) {
            $q->where('jenis', 'part')
                ->orWhereNull('jenis');
        });
    }

    public function scopeJenisSubPart($query)
    {
        return $query->where('jenis', 'sub_part');
    }

    public function scopeJenisKomponen($query)
    {
        return $query->where('jenis', 'komponen');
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
