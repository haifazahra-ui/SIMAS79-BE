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
        // Memanggil method updateStatusKaryawan dari model Karyawan (tetap dipertahankan seperti semula)
        Karyawan::updateStatusKaryawan($id_karyawan);
        Karyawan::updateStatusKaryawan($id_karyawan);
        \App\Models\Karyawan::updateStatusKaryawan($id_karyawan);
        Karyawan::updateStatusKaryawan($id_karyawan);
    }

    public function index()
    {
        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->get();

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

        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->get();

        // tambahkan formatted fields
        $penjualan_asset->transform(function($p) {
            $p->formatted_total_harga = isset($p->total_harga) ? number_format($p->total_harga, 0, ',', '.') : null;
            $p->formatted_jumlah_dibayar = isset($p->jumlah_terbayar) ? number_format($p->jumlah_terbayar, 0, ',', '.') : null;
            $p->formatted_sisa = isset($p->sisa) ? number_format($p->sisa, 0, ',', '.') : null;
            return $p;
        });

        return response()->json([
            "message" => "Data penjualan berhasil diambil.",
            'total' => $penjualan_asset->count(),
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal' => 'required|date',
            // harga_jual will be taken from inventaris server-side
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

        // Validasi kondisi & status inventaris (Hanya boleh kondisi 'Baik' dan status 'Tersedia')
        if ($inventaris->kondisi !== 'Baik' || $inventaris->status !== 'Tersedia') {
            return response()->json([
                "message" => "Barang tidak dapat dijual karena kondisinya bukan 'Baik' atau statusnya bukan 'Tersedia'"
            ], Response::HTTP_BAD_REQUEST);
        }

        // Cegah penjualan jika status inventaris tidak valid (tetap pertahankan daftar semula)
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

        if (strtolower($inventaris->kondisi ?? '') === 'rusak') {
            return response()->json([
                "message" => "Barang rusak tidak dapat dijual"
            ], Response::HTTP_BAD_REQUEST);
        }

        // server sebagai single source of truth: ambil total dari inventaris
        $totalHarga = (int) $inventaris->harga;
        $jumlahTerbayar = $validated['jumlah_terbayar'] ?? 0;

        if ($jumlahTerbayar > $totalHarga) {
            return response()->json([
                "message" => "Jumlah dibayar tidak boleh melebihi total harga."
            ], Response::HTTP_BAD_REQUEST);
        }

        $sisa = max(0, $totalHarga - $jumlahTerbayar);

        DB::beginTransaction();
        try {
            // prepare data untuk create, tetap pertahankan field nama yang sebelumnya digunakan
            $createData = [
                'id_karyawan' => $validated['id_karyawan'],
                'id_inventaris' => $validated['id_inventaris'],
                'tanggal' => $validated['tanggal'],
                'harga_jual' => $totalHarga, // server source
                'jumlah_terbayar' => $jumlahTerbayar,
                'sisa' => $sisa,
                'status' => $validated['status'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'keterangan' => $validated['keterangan'] ?? null,
            ];

            $penjualan = PenjualanAsset::create($createData);

            $statusMapping = [
                'belum lunas' => 'Belum Lunas',
                'lunas' => 'Terjual',
                'dibatalkan' => 'Tersedia'
            ];

            // update inventaris status
            $inventaris->update(['status' => $statusMapping[$validated['status']]]);

            $this->updateKaryawanStatus($validated['id_karyawan']);

            DB::commit();

            $penjualan = $penjualan->fresh()->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status']);
            // add formatted fields
            $penjualan->formatted_total_harga = number_format($totalHarga, 0, ',', '.');
            $penjualan->formatted_jumlah_dibayar = number_format($jumlahTerbayar, 0, ',', '.');
            $penjualan->formatted_sisa = number_format($sisa, 0, ',', '.');

            return response()->json([
                "message" => "Penjualan asset berhasil ditambahkan",
                'total' => 1,
                "data" => $penjualan
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat menyimpan data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'tanggal' => 'sometimes|date',
            //'harga_jual' => 'sometimes|numeric|min:0', // harga tetap berasal dari inventaris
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

            // Validasi kondisi & status inventaris (tetap dijaga seperti semula)
            if ($inventaris->kondisi !== 'Baik' || $inventaris->status !== 'Tersedia') {
                return response()->json([
                    "message" => "Data penjualan tidak dapat diperbarui karena kondisi atau status barang tidak valid untuk dijual"
                ], Response::HTTP_BAD_REQUEST);
            }

            // total harga berasal dari inventory
            $totalHarga = (int) $inventaris->harga;
            $terbayar = $validated['jumlah_terbayar'] ?? $penjualan->jumlah_terbayar ?? 0;

            if ($terbayar > $totalHarga) {
                return response()->json([
                    "message" => "Jumlah dibayar tidak boleh melebihi total harga."
                ], Response::HTTP_BAD_REQUEST);
            }

            $validated['sisa'] = max(0, $totalHarga - $terbayar);
            // ensure harga_jual stored remains consistent with inventory
            $validated['harga_jual'] = $totalHarga;
            // status mapping if provided
            if (isset($validated['status'])) {
                $statusMapping = [
                    'belum lunas' => 'Belum Lunas',
                    'lunas' => 'Terjual',
                    'dibatalkan' => 'Tersedia'
                ];
                $inventaris->update(['status' => $statusMapping[$validated['status']]]);
            }

            $penjualan->update($validated);

            if ($penjualan->id_karyawan) {
                $this->updateKaryawanStatus($penjualan->id_karyawan);
            }

            DB::commit();

            $penjualan = $penjualan->fresh()->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status']);
            $penjualan->formatted_total_harga = number_format($totalHarga, 0, ',', '.');
            $penjualan->formatted_jumlah_dibayar = number_format($penjualan->jumlah_terbayar ?? 0, 0, ',', '.');
            $penjualan->formatted_sisa = number_format($penjualan->sisa ?? 0, 0, ',', '.');

            return response()->json([
                "message" => "Penjualan asset berhasil diperbarui",
                'total' => 1,
                "data" => $penjualan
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

    public function show($id)
    {
        $penjualan = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])->find($id);

        if (!$penjualan) {
            return response()->json([
                "message" => "Data penjualan asset tidak ditemukan"
            ], Response::HTTP_NOT_FOUND);
        }

        $penjualan->formatted_total_harga = isset($penjualan->harga_jual) ? number_format($penjualan->harga_jual, 0, ',', '.') : null;
        $penjualan->formatted_jumlah_dibayar = isset($penjualan->jumlah_terbayar) ? number_format($penjualan->jumlah_terbayar, 0, ',', '.') : null;
        $penjualan->formatted_sisa = isset($penjualan->sisa) ? number_format($penjualan->sisa, 0, ',', '.') : null;

        return response()->json([
            "message" => "Detail penjualan berhasil di akses",
            'total' => 1,
            "data" => $penjualan
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $penjualan = PenjualanAsset::findOrFail($id);
            $inventaris = Inventaris::find($penjualan->id_inventaris);
            $id_karyawan = $penjualan->id_karyawan;

            if ($inventaris && $inventaris->status !== 'Tersedia') {
                $inventaris->update(['status' => 'Tersedia']);
            }

            $penjualan->delete();

            if ($id_karyawan) {
                $this->updateKaryawanStatus($id_karyawan);
            }

            DB::commit();

            return response()->json([
                "message" => "Data penjualan asset berhasil dihapus",
                'total' => 1,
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