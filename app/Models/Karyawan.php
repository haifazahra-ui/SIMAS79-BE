<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawan';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    // kolom yang boleh diisi mass-assignment
    protected $fillable = [
        'nip',
        'nama',
        'status',
    ];
}