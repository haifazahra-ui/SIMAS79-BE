<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Karyawan;

class Pinjamkembali extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
        "created_at",
        "updated_at"
    ];

    protected $table = 'peminjaman_pengembalian';

    protected $primaryKey = 'id_peminjaman';

    public $incrementing = true;

    protected $keyType = 'int';
    protected $fillable = [
        'id_karyawan',
        'nama_barang',
        'tanggal_peminjaman',
        'tanggal_pengembalian',
        'status',
    ];

    //buat relasi ke table karyawan biar nama karyawan itu tampil di detail peminjaman_pengembalian
//     public function karyawan()
// {
//     return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id');
// }

}