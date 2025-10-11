<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaris', function (Blueprint $table) {

            $table->increments('id_inventaris'); // primary key
            $table->string('nama_barang', 255);
            $table->string('tipe', 50);
            $table->string('no_inventaris', 50)->unique();
            $table->enum('kondisi', ['Baik', 'Rusak']);
            // UPDATED: enum status sesuai koreksi
            $table->enum('status', ['Tersedia', 'Dipinjam', 'Terjual', 'Tidak Tersedia', 'Belum Lunas', 'Permintaan Perbaikan', 'Dalam Perbaikan', 'Sudah Diperbaiki'])->default('Tersedia');
            $table->decimal('harga', 15, 2);
            $table->text('spesifikasi_barang')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('foto', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaris');
    }
};