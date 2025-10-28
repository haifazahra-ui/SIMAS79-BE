<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PenjualanAsset;
use App\Models\Inventaris;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PenjualanAssetController extends Controller
{
    // 🔹 Ambil semua data penjualan asset
    public function index()
    {
        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
            ->get();

        return response()->json([
            "message" => "Data penjualan asset berhasil diambil",
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }

    // 🔹 Tambah data baru penjualan
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal_penjualan' => 'required|date',
            'harga_jual' => 'required|numeric|min:0',
            // ✅ renamed enum
            'status' => 'required|in:Dibeli,Transaksi Belum Selesai,Dibatalkan',
            'metode_pembayaran' => 'required|in:Transfer,Tunai',
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Validasi gagal menambahkan data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        $inventaris = Inventaris::find($validated['id_inventaris']);
        if (!$inventaris) {
            return response()->json(["message" => "Data inventaris tidak ditemukan"], Response::HTTP_NOT_FOUND);
        }

        // 🔹 Validasi status Inventaris sebelum dijual
        if (in_array($inventaris->status, ['Dipinjam', 'Terjual', 'Belum Lunas', 'Permintaan Perbaikan', 'Dalam Perbaikan'])) {
            return response()->json([
                "message" => "Barang tidak bisa dijual dan dicicil karena statusnya saat ini: {$inventaris->status}"
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($inventaris->kondisi === 'Rusak') {
            return response()->json([
                "message" => "Barang dengan kondisi rusak tidak dapat dijual"
            ], Response::HTTP_BAD_REQUEST);
        }

        DB::beginTransaction();
        try {
            // 🔹 Buat data penjualan baru
            $penjualan = PenjualanAsset::create($validated);

            // 🔹 Sinkronisasi status inventaris
            if ($validated['status'] === 'Transaksi Belum Selesai') {
                $inventaris->update(['status' => 'Belum Lunas']);
            } elseif ($validated['status'] === 'Dibeli') {
                $inventaris->update(['status' => 'Terjual']);
            }

            DB::commit();

            return response()->json([
                "message" => "Penjualan asset berhasil ditambahkan",
                "data" => $penjualan->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat menyimpan data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // 🔹 Update data penjualan (misal Transaksi Belum Selesai → Dibeli, atau Transaksi Belum Selesai → Dibatalkan)
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'tanggal_penjualan' => 'sometimes|date',
            'harga_jual' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:Dibeli,Transaksi Belum Selesai,Dibatalkan',
            'metode_pembayaran' => 'sometimes|in:Transfer,Tunai',
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Validasi gagal mengubah data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        DB::beginTransaction();
        try {
            $penjualan = PenjualanAsset::findOrFail($id);
            $inventaris = Inventaris::find($penjualan->id_inventaris);

            // 🔹 Jika status berubah
            if (isset($validated['status'])) {
                if ($validated['status'] === 'Transaksi Belum Selesai') {
                    $inventaris->update(['status' => 'Belum Lunas']);
                } elseif ($validated['status'] === 'Dibeli') {
                    $inventaris->update(['status' => 'Terjual']);
                } elseif ($validated['status'] === 'Dibatalkan') {
                    // Jika pembelian dibatalkan (contoh dari status Transaksi Belum Selesai)
                    $inventaris->update(['status' => 'Tersedia']);
                }
            }

            $penjualan->update($validated);

            DB::commit();

            return response()->json([
                "message" => "Penjualan asset berhasil diperbarui",
                "data" => $penjualan->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(["message" => "Data penjualan asset tidak ditemukan"], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "message" => "Terjadi kesalahan saat mengubah data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // 🔹 Tampilkan detail satu data
    public function show($id)
    {
        try {
            $penjualan = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang,status'])
                ->findOrFail($id);

            return response()->json([
                "message" => "Data penjualan asset berhasil ditampilkan",
                "data" => $penjualan
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return response()->json([
                "message" => "Data penjualan asset tidak ditemukan",
                "error" => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    // 🔹 Hapus data
    public function destroy($id)
    {
        try {
            $penjualan = PenjualanAsset::findOrFail($id);
            $inventaris = Inventaris::find($penjualan->id_inventaris);

            // 🔹 Cegah penghapusan jika status masih Transaksi Belum Selesai
            if ($penjualan->status === 'Transaksi Belum Selesai') {
                return response()->json([
                    "message" => "Data penjualan dengan status 'Transaksi Belum Selesai' tidak dapat dihapus karena masih dalam proses cicilan."
                ], Response::HTTP_BAD_REQUEST);
            }

            // 🔹 Barang yang sudah terjual atau masih belum lunas juga tidak boleh dihapus
            if ($inventaris && in_array($inventaris->status, ['Terjual', 'Belum Lunas'])) {
                return response()->json([
                    "message" => "Tidak dapat menghapus data karena barang masih berstatus {$inventaris->status}"
                ], Response::HTTP_BAD_REQUEST);
            }

            $penjualan->delete();

            return response()->json([
                "message" => "Data penjualan asset berhasil dihapus",
                "data" => $penjualan
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(["message" => "Data tidak ditemukan"], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menghapus data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}