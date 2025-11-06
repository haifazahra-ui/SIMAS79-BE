<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inventaris;
use App\Models\PinjamKembali;
use App\Models\KendalaBarang;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Total aset dari tabel inventaris
        $totalAset = Inventaris::count();

        // Aset dipinjam (status = 'dipinjam')
        $asetDipinjam = PinjamKembali::where('status', 'dipinjam')->count();

        // Kendala aktif (status = 'aktif')
        $kendalaAktif = KendalaBarang::where('status', 'aktif')->count();

        // Aset populer (paling sering dipinjam)
        $asetPopuler = PinjamKembali::select('id_inventaris', DB::raw('COUNT(*) as total'))
        ->groupBy('id_inventaris')
        ->orderByDesc('total')
        ->take(5)
        ->with('inventaris:id_inventaris,nama_barang')
        ->get();

        // Aktivitas 7 hari terakhir (peminjaman)
        $aktivitasMingguan = PinjamKembali::select(
                DB::raw('DATE(created_at) as tanggal'),
                DB::raw('COUNT(*) as total')
            )
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'ASC')
            ->get();

        // Status aset (tersedia, dipinjam, rusak)
        $statusAset = [
            'dipinjam'  => Inventaris::where('status', 'dipinjam')->count(),
            'rusak'     => Inventaris::where('status', 'rusak')->count(),
            'tersedia'  => Inventaris::where('status', 'tersedia')->count(),
        ];

        // Barang stok menipis (jumlah < 5)
        $stokMenipis = Stok::where('kuantitas', '<', 5)->get(['nama_barang', 'kuantitas']);

        // Return JSON ke frontend
        return response()->json([
            'total_aset'         => $totalAset,
            'aset_dipinjam'      => $asetDipinjam,
            'kendala_aktif'      => $kendalaAktif,
            'aset_populer'       => $asetPopuler,
            'aktivitas_mingguan' => $aktivitasMingguan,
            'status_aset'        => $statusAset,
            'stok_menipis'       => $stokMenipis,
        ]);
    }
}
