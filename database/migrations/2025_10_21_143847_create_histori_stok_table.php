<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('histori_stok', function (Blueprint $table) {
            $table->id(); 
            $table->unsignedInteger('id_barang'); // Foreign key ke stok_barang
            $table->enum('tipe', ['Barang Masuk', 'Barang Keluar']);
            $table->integer('jumlah');
            $table->dateTime('tanggal_kejadian');
            $table->text('keterangan')->nullable(); // Opsional: untuk catatan tambahan
            $table->timestamps();

            // Foreign key constraint
            $table->foreign('id_barang')
                  ->references('id_barang')
                  ->on('stok_barang')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('histori_stok');
    }
};