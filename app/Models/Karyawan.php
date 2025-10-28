<?php

// App\Models\Karyawan.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    protected $table = 'karyawan';
    protected $fillable = ['nip', 'nama', 'status'];

    public static function updateStatusKaryawan($id_karyawan)
    {
        $hasActivePinjam = \App\Models\Pinjamkembali::where('id_karyawan', $id_karyawan)
            ->whereIn('status', ['Dipinjam', 'Sedang Diperbaiki'])
            ->exists();

        $hasActivePenjualan = \App\Models\PenjualanAsset::where('id_karyawan', $id_karyawan)
            ->where('status', 'Transaksi Belum Selesai')
            ->exists();

        $hasActiveKendala = \App\Models\KendalaBarang::where('id_karyawan', $id_karyawan)
            ->whereIn('status', ['Open', 'In progress', 'Closed']) // ✅ tetap dianggap aktif
            ->exists();

        $statusBaru = ($hasActivePinjam || $hasActivePenjualan || $hasActiveKendala)
            ? 'Active'
            : 'Inactive';

        self::where('id', $id_karyawan)->update(['status' => $statusBaru]);
    }
}