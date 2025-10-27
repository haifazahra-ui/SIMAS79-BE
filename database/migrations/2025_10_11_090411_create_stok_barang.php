<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         Schema::create('stok_barang', function (Blueprint $table) {
            $table->increments('id_barang'); // Primary Key
            $table->string('nama_barang', 100);
            $table->integer('kuantitas');
            $table->string('kategori', 50)->nullable();
            $table->decimal('harga', 15, 2)->nullable();
            $table->date('tanggal_transaksi')->nullable();
            $table->string('dibayar_oleh', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_barang');
    }
};