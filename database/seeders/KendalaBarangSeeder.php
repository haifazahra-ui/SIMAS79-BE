<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class KendalaBarangSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('kendala_barang')->insert([
            [
                'id_karyawan' => 1,
                'nama_barang' => 'Printer Canon G3020',
                'deskripsi_kendala' => 'Printer tidak bisa menarik kertas, kemungkinan roller aus.',
                'tanggal_kendala' => Carbon::now()->subDays(3)->toDateString(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id_karyawan' => 2,
                'nama_barang' => 'Laptop HP Pavilion',
                'deskripsi_kendala' => 'Laptop sering mati tiba-tiba, diduga karena overheating.',
                'tanggal_kendala' => Carbon::now()->subDays(1)->toDateString(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id_karyawan' => 3,
                'nama_barang' => 'Monitor LG 24"',
                'deskripsi_kendala' => 'Layar berkedip setiap beberapa detik.',
                'tanggal_kendala' => Carbon::now()->toDateString(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ]);
    }
}