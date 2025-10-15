<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PenjualanAssetSeeder extends Seeder
{
    public function run(): void
    {
        $peminjamanIds = DB::table('peminjaman_pengembalian')
            ->orderBy('id_peminjaman')
            ->pluck('id_peminjaman')
            ->take(2)
            ->toArray();

        // Jika ternyata tabel peminjaman kosong, hentikan
        if (empty($peminjamanIds)) {
            $this->command->warn('⚠️  Tidak ada data di tabel peminjaman_pengembalian, PenjualanAssetSeeder dilewati.');
            return;
        }

        DB::table('penjualan_asset')->truncate();

        DB::table('penjualan_asset')->insert([
            [
                'id_barang' => 1,
                'id_peminjaman' => $peminjamanIds[0] ?? null,
                'nama_pembeli' => 'PT Teknologi Nusantara',
                'tanggal_penjualan' => Carbon::now()->subDays(5),
                'harga_jual' => 8500000.00,
                'status_penjualan' => 'terjual',
                'metode_pembayaran' => 'transfer',
                'kondisi_barang' => 'Bekas - Baik',
                'keterangan' => 'Laptop dijual setelah 2 tahun penggunaan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_barang' => 2,
                'id_peminjaman' => $peminjamanIds[1] ?? null,
                'nama_pembeli' => 'CV Digital Media',
                'tanggal_penjualan' => Carbon::now()->subDays(2),
                'harga_jual' => 4500000.00,
                'status_penjualan' => 'pending',
                'metode_pembayaran' => 'e-wallet',
                'kondisi_barang' => 'Bekas - Normal',
                'keterangan' => 'Menunggu konfirmasi pembayaran',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}