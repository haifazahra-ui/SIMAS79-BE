<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Stok;
use Illuminate\Support\Carbon;

class StokKebutuhanSeeder extends Seeder
{
    public function run(): void
    {
        Stok::create([
            'nama_kebutuhan' => 'Laptop Dell Inspiron 14',
            'kuantitas' => 5,
            'kategori' => 'Elektronik',
            'budget' => 45000000.00,
            'cost' => 43750000.00,
            'transaction_date' => Carbon::now()->subDays(7),
            'paid_by' => 'Divisi IT',
            'notes' => 'Pembelian laptop untuk tim QA baru',
        ]);

        Stok::create([
            'nama_kebutuhan' => 'Printer LaserJet HP',
            'kuantitas' => 2,
            'kategori' => 'Perangkat Kantor',
            'budget' => 5000000.00,
            'cost' => 4800000.00,
            'transaction_date' => Carbon::now()->subDays(3),
            'paid_by' => 'Divisi Keuangan',
            'notes' => 'Untuk mengganti printer lama yang rusak',
        ]);
    }
}