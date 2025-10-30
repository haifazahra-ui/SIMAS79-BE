<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\HistoriStok; 

class Stok extends Model
{
    use HasFactory;

    protected $table = 'stok_barang';
    protected $primaryKey = 'id_barang'; 

    protected $fillable = [
        'nama_barang',
        'kuantitas',
        'kategori',
        'harga',
        'tanggal_transaksi',
        'dibayar_oleh',
        'notes',
        'total',
    ];

    /**
     * Relasi ke HistoriStok
     */
    public function historiStok()
    {
        return $this->hasMany(HistoriStok::class, 'id_barang', 'id_barang');
    }

    /**
     * Method helper untuk mencatat histori
     */
    public function catatHistori($tipe, $jumlah, $keterangan = null)
    {
        return $this->historiStok()->create([
            'tipe' => $tipe,
            'jumlah' => $jumlah,
            'tanggal_kejadian' => now(),
            'keterangan' => $keterangan
        ]);
    }
}
