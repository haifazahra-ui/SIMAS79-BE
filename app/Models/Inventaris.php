<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventaris extends Model
{
    use HasFactory;

    protected $table = 'inventaris';
    protected $primaryKey = 'id_inventaris';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_barang',
        'tipe',
        'no_inventaris',
        'kondisi',
        'status',
        'harga',
        'spesifikasi_barang',
        'keterangan',
        'foto',
    ];


    public function peminjaman()
    {
        return $this->hasMany(Pinjamkembali::class, 'id_inventaris', 'id_inventaris');
    }

    public function kendala()
    {
        return $this->hasMany(KendalaBarang::class, 'id_inventaris', 'id_inventaris');
    }
}