<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjualanAsset extends Model
{
    protected $table = 'penjualan_asset';
    protected $primaryKey = 'id_penjualan';
    public $timestamps = true;

    protected $fillable = [
        'id_inventaris',
        'id_karyawan',
        'tanggal_penjualan',
        'harga_jual',
        'status',
        'metode_pembayaran',
        'kondisi_barang',
        'keterangan',
    ];

    // Relasi ke tabel Karyawan
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    // Relasi ke tabel Inventaris
    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class, 'id_inventaris');
    }
}