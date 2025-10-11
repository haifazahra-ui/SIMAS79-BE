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
         Schema::create('stoks_kebutuhans', function (Blueprint $table) {

            $table->increments('id_kebutuhan'); // Primary Key
            $table->string('nama_kebutuhan', 100);
            $table->integer('kuantitas');
            $table->string('kategori', 50)->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->decimal('cost', 15, 2)->nullable();
            $table->date('transaction_date')->nullable();
            $table->string('paid_by', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_kebutuhans');
    }
};