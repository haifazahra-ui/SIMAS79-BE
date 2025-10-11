<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventaris extends Model
{
    use HasFactory;
    protected $guarded = [
        "id",
        "created_at",
        "update_at"
    ];

    protected $table = 'inventaris'; // nama tabel

    protected $primaryKey = 'id_barang'; // primary key sesuai migration

    public $incrementing = true; // SERIAL -> auto increment

    protected $keyType = 'int'; // tipe integer

    protected $fillable = [
        'id_inventaris',
        'nama_barang',
        'tipe',
        'no_inventaris',
        'kondisi',
        'status',
        'harga',
        'spesifikasi_barang',
        'keterangan',
        'last_check_notes',
        'last_check_date',
        'kode_qr',
    ];
}