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

            // 🔄 Relasi baru
            $table->unsignedInteger('id_inventaris')->nullable(); // relasi ke inventaris
            $table->unsignedBigInteger('id_karyawan')->nullable(); // relasi ke karyawan
            $table->timestamp('tanggal_penjualan')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->decimal('harga_jual', 15, 2);
            $table->enum('status', ['Dibeli', 'Transaksi Belum Selesai', 'Dibatalkan']);
            $table->enum('metode_pembayaran', ['Transfer', 'Tunai']);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            // 🔄 Relasi ke tabel inventaris
            $table->foreign('id_inventaris')
                ->references('id_inventaris')
                ->on('inventaris')
                ->onUpdate('cascade')
                ->onDelete('set null');

            // 🔄 Relasi ke tabel karyawan
            $table->foreign('id_karyawan')
                ->references('id')
                ->on('karyawan')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_asset');
    }
};