<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenjualanAsset extends Model
{
    use HasFactory;

    protected $table = 'penjualan_asset';
    protected $primaryKey = 'id_penjualan';

    protected $fillable = [
        'id_inventaris',
        'id_karyawan',
        'harga_jual',
        'jumlah_terbayar',
        'sisa',
        'status',
        'metode_pembayaran',
        'tanggal',
        'keterangan',
    ];

    // Relasi ke tabel Inventaris
    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class, 'id_inventaris', 'id_inventaris');
    }

    // Relasi ke tabel Karyawan
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id');
    }
}
