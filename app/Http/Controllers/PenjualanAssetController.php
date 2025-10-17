<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PenjualanAsset; 
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class PenjualanAssetController extends Controller
{
    // INDEX - ambil semua data dengan relasi
    public function index() {
        $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
            ->get();

        return response()->json([
            "message" => "Data penjualan asset berhasil diambil",
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }

    // STORE - tambah data baru
    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal_penjualan' => 'required|date',
            'harga_jual' => 'required|numeric',
            'status' => 'required|in:Open,In progress,Closed',
            'metode_pembayaran' => 'nullable|string|max:100',
            'kondisi_barang' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Gagal menambahkan data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        try {
            $penjualan_asset = PenjualanAsset::create($validated);
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menyimpan data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            "message" => "Data penjualan asset berhasil ditambahkan",
            "data" => $penjualan_asset->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
        ], Response::HTTP_CREATED);
    }

    // UPDATE - ubah data
    public function update(Request $request, $id) {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'sometimes|exists:karyawan,id',
            'id_inventaris' => 'sometimes|exists:inventaris,id_inventaris',
            'tanggal_penjualan' => 'sometimes|date',
            'harga_jual' => 'sometimes|numeric',
            'status' => 'sometimes|in:Open,In progress,Closed',
            'metode_pembayaran' => 'nullable|string|max:100',
            'kondisi_barang' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Gagal mengubah data penjualan asset",
                "errors" => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        try {
            $penjualan_asset = PenjualanAsset::findOrFail($id);
            $penjualan_asset->update($validated);
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat mengubah data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            "message" => "Data penjualan asset berhasil diubah",
            "data" => $penjualan_asset->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
        ], Response::HTTP_OK);
    }

    // SHOW - tampilkan 1 data
    public function show($id) {
        try {
            $penjualan_asset = PenjualanAsset::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
                ->findOrFail($id);
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Data penjualan asset tidak ditemukan",
                "error" => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            "message" => "Data penjualan asset berhasil ditampilkan",
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }

    // DESTROY - hapus data
    public function destroy($id) {
        try {
            $penjualan_asset = PenjualanAsset::findOrFail($id);
            $penjualan_asset->delete();
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menghapus data penjualan asset",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            "message" => "Data penjualan asset berhasil dihapus",
            "data" => $penjualan_asset
        ], Response::HTTP_OK);
    }
}