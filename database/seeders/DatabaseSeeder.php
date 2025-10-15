<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Inventaris;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    
    public function run(): void
    {
        // Seeder bawaan contoh user
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        ]);

        Inventaris::create([
        'id_inventaris' => 1001,
        'nama_barang' => 'Laptop Lenovo ThinkPad T480',
        'tipe' => 'Elektronik',
        'no_inventaris' => 'INV-LPT-2024-001',
        'kondisi' => 'baik',
        'status' => 'tersedia',
        'harga' => 12500000.00,
        'spesifikasi_barang' => 'Core i7, RAM 16GB, SSD 512GB',
        'keterangan' => 'Digunakan di Divisi IT',
        'last_check_notes' => 'Perlu update software',
        'last_check_date' => Carbon::now()->subDays(5),
        'kode_qr' => 'QR930A12', 
        ]);

        $this->call([
            StokKebutuhanSeeder::class,
             KaryawanSeeder::class,
             InventarisSeeder::class,
             KendalaBarangSeeder::class,
             PeminjamanPengembalianSeeder::class,
             PenjualanAssetSeeder::class,
        ]);

        // Tambahkan seeder lain di sini
        $this->call([
            TaskSeeder::class,
            // seeder lain kalau nanti kamu buat, tinggal tambahkan di sini
        ]);
    }
}