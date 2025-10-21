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

<<<<<<< HEAD

=======
    // Relasi ke peminjaman
<<<<<<< HEAD
>>>>>>> dacb71f (fix: set primary key id_barang di model Inventaris agar find, update, dan delete berfungsi dengan benar)
    public function peminjaman()
    {
        return $this->hasMany(Pinjamkembali::class, 'id_inventaris', 'id_inventaris');
    }

    public function kendala()
    {
        return $this->hasMany(KendalaBarang::class, 'id_inventaris', 'id_inventaris');
    }
=======
    // public function peminjaman()
    // {
    //     return $this->hasMany(Pinjamkembali::class, 'id_inventaris', 'id_inventaris');
    // }

    // // Relasi ke kendala barang
    // public function kendala()
    // {
    //     return $this->hasMany(KendalaBarang::class, 'id_inventaris', 'id_inventaris');
    // }
>>>>>>> 3b0b1e9 (fix: set primary key id_barang di model Inventaris agar find, update, dan delete berfungsi dengan benar)
}