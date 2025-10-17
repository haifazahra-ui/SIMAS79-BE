<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Karyawan;
use App\Models\Inventaris;

class Pinjamkembali extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_pengembalian';
    protected $primaryKey = 'id_peminjaman';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_karyawan',
        'id_inventaris',
        'tanggal_peminjaman',
        'tanggal_pengembalian',
        'status',
        'notes',
    ];

    // 🔹 Relasi ke tabel Karyawan
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id');
    }

    // 🔹 Relasi ke tabel Inventaris
    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class, 'id_inventaris', 'id_inventaris');
    }
}