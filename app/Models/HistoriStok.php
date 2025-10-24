<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Stok; 

class HistoriStok extends Model
{
    use HasFactory;

    protected $table = 'histori_stok';

    protected $fillable = [
        'id_barang',
        'tipe',
        'jumlah',
        'tanggal_kejadian',
        'keterangan'
    ];

    protected $casts = [
        'tanggal_kejadian' => 'datetime',
    ];

    /**
     * Relasi ke StokBarang
     */
    public function stokBarang()
    {
        return $this->belongsTo(Stok::class, 'id_barang', 'id_barang');
    }
}