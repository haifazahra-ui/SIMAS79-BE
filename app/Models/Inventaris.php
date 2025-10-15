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
        "updated_at"
    ];

    protected $table = 'inventaris';

    protected $primaryKey = 'id_barang';

    public $incrementing = true;

    protected $keyType = 'int';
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