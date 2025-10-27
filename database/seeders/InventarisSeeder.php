<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class InventarisSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan tabel agar auto increment reset
        DB::table('inventaris')->truncate();

        DB::table('inventaris')->insert([
            [
                'id_inventaris' => 1001,
                'nama_barang' => 'Laptop Lenovo ThinkPad X1 Carbon',
                'tipe' => 'Elektronik',
                'no_inventaris' => 'INV-001',
                'kondisi' => 'baik',
                'status' => 'tersedia',
                'harga' => 8500000,
                'spesifikasi_barang' => 'Intel i5, 8GB RAM, SSD 512GB',
                'keterangan' => 'Digunakan untuk staf administrasi',
                'last_check_notes' => 'Normal',
                'last_check_date' => Carbon::now()->subDays(10),
                'kode_qr' => 'QR-INV-001',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id_inventaris' => 1002,
                'nama_barang' => 'Proyektor Epson EB-X06',
                'tipe' => 'Elektronik',
                'no_inventaris' => 'INV-002',
                'kondisi' => 'baik',
                'status' => 'tersedia',
                'harga' => 4500000,
                'spesifikasi_barang' => '3300 lumens, resolusi XGA',
                'keterangan' => 'Digunakan untuk ruang rapat utama',
                'last_check_notes' => 'Perlu dibersihkan lensa',
                'last_check_date' => Carbon::now()->subDays(5),
                'kode_qr' => 'QR-INV-002',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ]);
    }
}