<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    protected $table = 'karyawan';
    protected $fillable = ['nip', 'nama', 'status'];

    public static function updateStatusKaryawan($id_karyawan)
    {
        // Gunakan Pinjamkembali (sesuai dengan nama model yang sebenarnya)
        $hasActivePinjam = \App\Models\Pinjamkembali::where('id_karyawan', $id_karyawan)
            ->whereIn('status', ['Dipinjam', 'Sedang Diperbaikan'])
            ->exists();

        $hasActivePenjualan = \App\Models\PenjualanAsset::where('id_karyawan', $id_karyawan)
            ->where('status', 'belum lunas')
            ->exists();

        $hasActiveKendala = \App\Models\KendalaBarang::where('id_karyawan', $id_karyawan)
            ->whereIn('status', ['Open', 'In progress'])
            ->exists();

        $statusBaru = ($hasActivePinjam || $hasActivePenjualan || $hasActiveKendala)
            ? 'Active'
            : 'Inactive';

        self::where('id', $id_karyawan)->update(['status' => $statusBaru]);
    }
}