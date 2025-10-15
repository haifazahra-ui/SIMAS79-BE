<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaris', function (Blueprint $table) {
            $table->increments('id_barang');
            $table->integer('id_inventaris')->unique();
            $table->text('nama_barang');
            $table->string('tipe', 50);
            $table->string('no_inventaris', 50)->unique(); 
            $table->enum('kondisi', ['baik', 'rusak']);
            $table->enum('status', ['tersedia', 'dipinjam', 'dikembalikan']);
            $table->decimal('harga', 15, 2);
            $table->text('spesifikasi_barang')->nullable();
            $table->text('keterangan')->nullable();
            $table->text('last_check_notes')->nullable();
            $table->date('last_check_date')->nullable();
            $table->string('kode_qr', 255)->nullable();
            $table->timestamps(); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaris');
    }
};