<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KendalaBarang extends Model
{
    use HasFactory;

    protected $table = 'kendala_barang';

    protected $fillable = [
        'id_karyawan',
        'id_inventaris',
        'deskripsi_kendala',
        'tanggal_kendala',
    ];

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id');
    }

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class, 'id_inventaris', 'id_inventaris');
    }
}