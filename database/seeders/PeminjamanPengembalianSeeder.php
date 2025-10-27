<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PeminjamanPengembalianSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('ALTER SEQUENCE peminjaman_pengembalian_id_peminjaman_seq RESTART WITH 1;');
        DB::table('peminjaman_pengembalian')->truncate();

        DB::table('peminjaman_pengembalian')->insert([
            [
                'id_karyawan' => 1,
                'nama_barang' => 'Laptop Lenovo ThinkPad',
                'tanggal_peminjaman' => Carbon::now()->subDays(10),
                'tanggal_pengembalian' => Carbon::now()->subDays(3),
                'status' => 'Dikembalikan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_karyawan' => 2,
                'nama_barang' => 'Proyektor Epson',
                'tanggal_peminjaman' => Carbon::now()->subDays(5),
                'tanggal_pengembalian' => null,
                'status' => 'Dipinjam',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}