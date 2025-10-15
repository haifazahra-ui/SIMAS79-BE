<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan_asset', function (Blueprint $table) {
            $table->id('id_penjualan');
            $table->unsignedBigInteger('id_barang');
            $table->unsignedBigInteger('id_peminjaman')->nullable();
            $table->string('nama_pembeli', 100);
            $table->timestamp('tanggal_penjualan')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->decimal('harga_jual', 15, 2);
            $table->string('status_penjualan', 30)->default('terjual');
            $table->string('metode_pembayaran', 50)->nullable();
            $table->string('kondisi_barang', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('id_barang')
                ->references('id_barang')
                ->on('inventaris')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_peminjaman')
                ->references('id_peminjaman')
                ->on('peminjaman_pengembalian')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_asset');
    }
};