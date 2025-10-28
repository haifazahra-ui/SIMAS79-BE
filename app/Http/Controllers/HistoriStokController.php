<?php

namespace App\Http\Controllers;

use App\Models\HistoriStok;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HistoriStokController extends Controller
{
    // ✅ GET - Ambil semua histori stok
    public function index()
    {
        $data = HistoriStok::orderBy('tanggal_kejadian', 'desc')->get();
        return response()->json($data, 200);
    }

    // ✅ POST - Tambahkan histori stok baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_barang' => 'required|integer|exists:stok,id_barang',
            'tipe' => 'required|in:Barang Masuk,Barang Keluar',
            'jumlah' => 'required|numeric|min:1',
            'tanggal_kejadian' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $histori = HistoriStok::create($validated);

        return response()->json([
            'message' => 'Histori stok berhasil ditambahkan',
            'data' => $histori
        ], 201);
    }

    // ✅ GET by ID
    public function show($id)
    {
        $histori = HistoriStok::find($id);
        if (!$histori) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }
        return response()->json($histori);
    }

    // ✅ DELETE histori stok
    public function destroy($id)
    {
        $histori = HistoriStok::find($id);
        if (!$histori) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }
        $histori->delete();

        return response()->json(['message' => 'Data berhasil dihapus']);
    }
}
