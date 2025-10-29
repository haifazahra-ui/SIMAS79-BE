<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_asset', function (Blueprint $table) {
            // Tambah kolom baru jika belum ada
            if (!Schema::hasColumn('penjualan_asset', 'jumlah_terbayar')) {
                $table->decimal('jumlah_terbayar', 15, 2)->default(0);
            }

            if (!Schema::hasColumn('penjualan_asset', 'sisa')) {
                $table->decimal('sisa', 15, 2)->default(0);
            }

            // Ubah nama kolom tanggal_penjualan -> tanggal
            if (Schema::hasColumn('penjualan_asset', 'tanggal_penjualan')) {
                $table->renameColumn('tanggal_penjualan', 'tanggal');
            }
        });

        // Ubah constraint ENUM status manual (karena PostgreSQL tidak support enum()->change())
        DB::statement("ALTER TABLE penjualan_asset DROP CONSTRAINT IF EXISTS penjualan_asset_status_check");
        DB::statement("ALTER TABLE penjualan_asset ADD CONSTRAINT penjualan_asset_status_check CHECK (status IN ('lunas', 'belum lunas', 'dibatalkan'))");
        DB::statement("ALTER TABLE penjualan_asset ALTER COLUMN status SET DEFAULT 'belum lunas'");
    }

    public function down(): void
    {
        // Rollback constraint status ke versi lama
        DB::statement("ALTER TABLE penjualan_asset DROP CONSTRAINT IF EXISTS penjualan_asset_status_check");
        DB::statement("ALTER TABLE penjualan_asset ADD CONSTRAINT penjualan_asset_status_check CHECK (status IN ('Dibeli', 'Transaksi Belum Selesai', 'Dibatalkan'))");
        DB::statement("ALTER TABLE penjualan_asset ALTER COLUMN status SET DEFAULT 'Transaksi Belum Selesai'");

        // Drop kolom tambahan & kembalikan nama kolom
        Schema::table('penjualan_asset', function (Blueprint $table) {
            if (Schema::hasColumn('penjualan_asset', 'jumlah_terbayar')) {
                $table->dropColumn('jumlah_terbayar');
            }

            if (Schema::hasColumn('penjualan_asset', 'sisa')) {
                $table->dropColumn('sisa');
            }

            if (Schema::hasColumn('penjualan_asset', 'tanggal')) {
                $table->renameColumn('tanggal', 'tanggal_penjualan');
            }
        });
    }
};
