<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman_pengembalian', function (Blueprint $table) {
            $table->id('id_peminjaman');
            $table->unsignedBigInteger('id_karyawan')->nullable();
            $table->unsignedInteger('id_inventaris')->nullable();
            $table->date('tanggal_peminjaman')->default(DB::raw('CURRENT_DATE'));
            $table->date('tanggal_pengembalian')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['Dipinjam', 'Dikembalikan', 'Sedang Diperbaikan'])->default('Dipinjam');
            $table->timestamps();

            $table->foreign('id_karyawan')
                ->references('id')->on('karyawan')
                ->onDelete('set null');

            $table->foreign('id_inventaris')
                ->references('id_inventaris')->on('inventaris')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman_pengembalian');
    }
};