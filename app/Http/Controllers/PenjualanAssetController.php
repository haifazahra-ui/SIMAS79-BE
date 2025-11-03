<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PenjualanAsset;
use App\Models\Inventaris;
use App\Models\Karyawan;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PenjualanAssetController extends Controller
{
    private function updateKaryawanStatus($id_karyawan)
    {
        \App\Models\Karyawan::updateStatusKaryawan($id_karyawan);
    }

    /**
     * 🔹 Ambil semua data penjualan asset
     */
    public function index()
    {
        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->get();

        // Perbaiki status inventaris jika tidak sinkron
        foreach ($penjualan_asset as $p) {
            $inventaris = $p->inventaris;
            if (!$inventaris) continue;

            $statusBaru = match ($p->status) {
                'lunas' => 'Terjual',
                'belum lunas' => 'Belum Lunas',
                'dibatalkan' => 'Tersedia',
                default => $inventaris->status,
            };

            if ($inventaris->status !== $statusBaru) {
                $inventaris->update(['status' => $statusBaru]);
            }
        }

        // Reload ulang data setelah update status
        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->get();

        return response()->json([
            "message" => "Data penjualan asset berhasil diambil",
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }


    /**
     * 🔹 Tambah data penjualan asset baru
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal' => 'required|date',
            'harga_jual' => 'required|numeric|min:0',
            'jumlah_terbayar' => 'nullable|numeric|min:0',
            'status' => 'required|in:lunas,belum lunas,dibatalkan',
            'metode_pembayaran' => 'required|in:Transfer,Tunai',
            'keterangan' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Gagal menambahkan data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();
        $inventaris = Inventaris::find($validated['id_inventaris']);

        if (!$inventaris) {
            return response()->json([
                "message" => "Data inventaris tidak ditemukan"
            ], Response::HTTP_NOT_FOUND);
        }

        // ✅ Validasi kondisi & status inventaris (Hanya boleh kondisi 'Baik' dan status 'Tersedia')
        if ($inventaris->kondisi !== 'Baik' || $inventaris->status !== 'Tersedia') {
            return response()->json([
                "message" => "Barang tidak dapat dijual karena kondisinya bukan 'Baik' atau statusnya bukan 'Tersedia'"
            ], Response::HTTP_BAD_REQUEST);
        }

        // 🔸 Cegah penjualan jika status inventaris tidak valid
        $status_tidak_bisa_dijual = [
            'Dipinjam',
            'Terjual',
            'Belum Lunas',
            'Permintaan Perbaikan',
            'Dalam Perbaikan'
        ];

        if (in_array($inventaris->status, $status_tidak_bisa_dijual)) {
            return response()->json([
                "message" => "Barang tidak bisa dijual karena statusnya saat ini: {$inventaris->status}"
            ], Response::HTTP_BAD_REQUEST);
        }

        // 🔸 Barang rusak tidak boleh dijual
        if (strtolower($inventaris->kondisi ?? '') === 'rusak') {
            return response()->json([
                "message" => "Barang rusak tidak dapat dijual"
            ], Response::HTTP_BAD_REQUEST);
        }

        // 🔸 Hitung otomatis sisa pembayaran
        $validated['jumlah_terbayar'] = $validated['jumlah_terbayar'] ?? 0;
        $validated['sisa'] = max(0, $validated['harga_jual'] - $validated['jumlah_terbayar']);

        DB::beginTransaction();
        try {
            $penjualan = PenjualanAsset::create($validated);

            // 🔸 Tentukan status inventaris baru
            $statusMapping = [
                'belum lunas' => 'Belum Lunas',
                'lunas' => 'Terjual',
                'dibatalkan' => 'Tersedia'
            ];

            $inventaris->update(['status' => $statusMapping[$validated['status']]]);

            // Update status karyawan
            $this->updateKaryawanStatus($validated['id_karyawan']);

            DB::commit();

            return response()->json([
                "message" => "Penjualan asset berhasil ditambahkan",
                "data" => $penjualan->fresh()->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat menyimpan data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * 🔹 Update data penjualan asset
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'tanggal' => 'sometimes|date',
            'harga_jual' => 'sometimes|numeric|min:0',
            'jumlah_terbayar' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:lunas,belum lunas,dibatalkan',
            'metode_pembayaran' => 'sometimes|in:Transfer,Tunai',
            'keterangan' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Validasi gagal mengubah data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::beginTransaction();
        try {
            $penjualan = PenjualanAsset::findOrFail($id);
            $inventaris = Inventaris::findOrFail($penjualan->id_inventaris);
            $validated = $validator->validated();

            // ✅ Validasi kondisi & status inventaris (Hanya boleh kondisi 'Baik' dan status 'Tersedia')
            if ($inventaris->kondisi !== 'Baik' || $inventaris->status !== 'Tersedia') {
                return response()->json([
                    "message" => "Data penjualan tidak dapat diperbarui karena kondisi atau status barang tidak valid untuk dijual"
                ], Response::HTTP_BAD_REQUEST);
            }

            // 🔸 Hitung ulang sisa pembayaran
            $harga = $validated['harga_jual'] ?? $penjualan->harga_jual;
            $terbayar = $validated['jumlah_terbayar'] ?? $penjualan->jumlah_terbayar;
            $validated['sisa'] = max(0, $harga - $terbayar);

            // 🔸 Update status inventaris jika status penjualan berubah
            if (isset($validated['status'])) {
                $statusMapping = [
                    'belum lunas' => 'Belum Lunas',
                    'lunas' => 'Terjual',
                    'dibatalkan' => 'Tersedia'
                ];
                $inventaris->update(['status' => $statusMapping[$validated['status']]]);
            }

            $penjualan->update($validated);

            // Update status karyawan
            if ($penjualan->id_karyawan) {
                $this->updateKaryawanStatus($penjualan->id_karyawan);
            }

            DB::commit();

            return response()->json([
                "message" => "Penjualan asset berhasil diperbarui",
                "data" => $penjualan->fresh()->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Data tidak ditemukan"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat mengubah data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * 🔹 Tampilkan satu data penjualan asset berdasarkan ID
     */
    public function show($id)
    {
        $penjualan = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->find($id);

        if (!$penjualan) {
            return response()->json([
                "message" => "Data penjualan asset tidak ditemukan"
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            "message" => "Data penjualan asset berhasil diambil",
            "data" => $penjualan
        ], Response::HTTP_OK);
    }


    /**
     * 🔹 Hapus data penjualan asset
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $penjualan = PenjualanAsset::findOrFail($id);
            $inventaris = Inventaris::find($penjualan->id_inventaris);
            $id_karyawan = $penjualan->id_karyawan;

            // 🔸 Saat dihapus, ubah status inventaris jadi 'Tersedia' lagi
            if ($inventaris && $inventaris->status !== 'Tersedia') {
                $inventaris->update(['status' => 'Tersedia']);
            }

            $penjualan->delete();

            // Update status karyawan setelah hapus
            if ($id_karyawan) {
                $this->updateKaryawanStatus($id_karyawan);
            }

            DB::commit();

            return response()->json([
                "message" => "Data penjualan asset berhasil dihapus"
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Data tidak ditemukan"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat menghapus data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
