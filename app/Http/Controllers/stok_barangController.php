<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stok; 
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class stok_barangController extends Controller
{
    // 🔹 INDEX — Ambil semua data stok
    public function index() 
    {
        $stok_barang = Stok::all();

        return response()->json([
            "message" => "Data stok barang berhasil diambil",
            "data" => $stok_barang
        ], Response::HTTP_OK);
    }

    // 🔹 STORE — Tambah data stok baru
    public function store(Request $request) 
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'kuantitas' => 'required|integer|min:0',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'tanggal_transaksi' => 'required|date',
            'dibayar_oleh' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Gagal menambahkan data stok barang",
                "errors" => $validator->errors()
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        $validated = $validator->validated();

        try {
            // 🔹 Logic total stok: stok baru, jadi total = kuantitas awal
            $validated['total'] = $validated['kuantitas'];

            $createdstok_kebutuhan = Stok::create($validated);

            // (Opsional) Catat histori kalau dibutuhkan
            // $createdstok_kebutuhan->catatHistori('masuk', $validated['kuantitas'], 'Stok awal ditambahkan');

        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menyimpan data stok barang",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
    
        return response()->json([
            "message" => "Data stok barang berhasil ditambahkan",
            "data" => $createdstok_kebutuhan
        ], Response::HTTP_CREATED);
    }

    // 🔹 UPDATE — Ubah data stok, sekaligus update total stok
    public function update(Request $request, $id) 
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'sometimes|string|max:255',
            'kuantitas' => 'required|integer|min:0',
            'kategori' => 'sometimes|string|max:100',
            'harga' => 'sometimes|numeric|min:0',
            'tanggal_transaksi' => 'sometimes|date',
            'dibayar_oleh' => 'sometimes|string|max:100',
            'notes' => 'nullable|string',
            'tipe' => 'required|in:masuk,keluar', // 🔹 untuk menentukan logic stok
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Gagal mengubah data stok barang",
                "errors" => $validator->errors()
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        $validated = $validator->validated();

        try {
            $stok_barang = Stok::findOrFail($id);

            // 🔹 Logic total stok berdasarkan tipe transaksi
            if ($validated['tipe'] === 'masuk') {
                $stok_barang->total += $validated['kuantitas'];
            } elseif ($validated['tipe'] === 'keluar') {
                $stok_barang->total -= $validated['kuantitas'];

                // Cegah total menjadi negatif
                if ($stok_barang->total < 0) {
                    return response()->json([
                        "message" => "Stok tidak boleh kurang dari 0",
                        "total_sekarang" => $stok_barang->total + $validated['kuantitas']
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            // 🔹 Update data lainnya
            $stok_barang->update([
                'nama_barang' => $validated['nama_barang'] ?? $stok_barang->nama_barang,
                'kuantitas' => $validated['kuantitas'],
                'kategori' => $validated['kategori'] ?? $stok_barang->kategori,
                'harga' => $validated['harga'] ?? $stok_barang->harga,
                'tanggal_transaksi' => $validated['tanggal_transaksi'] ?? $stok_barang->tanggal_transaksi,
                'dibayar_oleh' => $validated['dibayar_oleh'] ?? $stok_barang->dibayar_oleh,
                'notes' => $validated['notes'] ?? $stok_barang->notes,
                'total' => $stok_barang->total,
            ]);

            // (Opsional) Catat histori transaksi stok
            // $stok_barang->catatHistori($validated['tipe'], $validated['kuantitas'], $validated['notes'] ?? null);

        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat mengubah data stok barang",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
    
        return response()->json([
            "message" => "Data stok barang berhasil diubah",
            "data" => $stok_barang
        ], Response::HTTP_OK);
    }

    // 🔹 SHOW — Menampilkan satu data stok
    public function show($id) 
    {
        try {
            $stok_barang = Stok::findOrFail($id);
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menampilkan data stok barang",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
        
        return response()->json([
            "message" => "Data stok barang berhasil ditampilkan",
            "data" => $stok_barang
        ], Response::HTTP_OK);
    }

    // 🔹 DESTROY — Hapus data stok
    public function destroy($id) 
    {
        try {
            $stok_barang = Stok::findOrFail($id);
            $stok_barang->delete();
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menghapus data stok barang",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
        
        return response()->json([
            "message" => "Data stok barang berhasil dihapus",
            "data" => $stok_barang
        ], Response::HTTP_OK);
    }
}
