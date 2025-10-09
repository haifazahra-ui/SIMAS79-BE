<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;

class TaskSeeder extends Seeder
{
    public function run()
    {
        $tasks = [
            ['title' => 'Buat desain API', 'is_done' => false],
            ['title' => 'Tulis dokumentasi', 'is_done' => false],
            ['title' => 'Review PR frontend', 'is_done' => true],
            ['title' => 'Setup cron job', 'is_done' => false],
            ['title' => 'Deploy ke staging', 'is_done' => true],
        ];

        foreach ($tasks as $t) {
            // updateOrCreate supaya aman jika dijalankan berulang
            Task::updateOrCreate(['title' => $t['title']], $t);
        }
    }
}