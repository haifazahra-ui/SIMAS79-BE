<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kendala_barang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_karyawan')->nullable();
            $table->unsignedInteger('id_inventaris')->nullable();
            $table->text('deskripsi_kendala')->nullable();
            $table->date('tanggal_kendala')->default(DB::raw('CURRENT_DATE'));
            $table->enum('status', ['Open', 'In progress', 'Closed'])->default('Open');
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
        Schema::dropIfExists('kendala_barang');
    }
};