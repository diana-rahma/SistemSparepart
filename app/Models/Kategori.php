<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'kategoris';

    protected $fillable = [
        'nama',
        'kode',
        'deskripsi',
    ];

    public function models()
    {
        return $this->hasMany(VehicleModel::class, 'id_kategori');
    }

    public function tipeKendaraans()
    {
        return $this->hasMany(TipeKendaraan::class, 'id_kategori');
    }
}
