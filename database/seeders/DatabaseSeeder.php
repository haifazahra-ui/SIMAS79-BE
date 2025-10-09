<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeder bawaan contoh user
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Tambahkan seeder lain di sini
        $this->call([
            TaskSeeder::class,
            // seeder lain kalau nanti kamu buat, tinggal tambahkan di sini
        ]);
    }
}