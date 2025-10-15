<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stok extends Model
{
    use HasFactory;

    protected $table = 'stoks_kebutuhan';
    protected $primaryKey = 'id_kebutuhan';
    
    protected $fillable = [
        'nama_kebutuhan',
        'kuantitas',
        'kategori',
        'budget',
        'cost',
        'transaction_date',
        'paid_by',
        'notes',
    ];
}