<?php

namespace App\Http\Controllers;

use App\Models\HistoriStok;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HistoriStokController extends Controller
{

    /**
     * 🔹 Ambil semua histori stok
     */
    public function index()
    {
        $data = HistoriStok::orderBy('tanggal_kejadian', 'desc')->get();
        return response()->json($data, 200);
    }


    /**
     * 🔹 Tambahkan histori stok baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_barang' => 'required|integer|exists:stok_barang,id_barang',
            'tipe' => 'required|in:Barang Masuk,Barang Keluar',
            'jumlah' => 'required|numeric|min:1',
            'tanggal_kejadian' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $histori = HistoriStok::create($validated);

        return response()->json([
            'message' => 'Histori stok berhasil ditambahkan',
            'total' => $histori->count(),
            'data' => $histori
        ], 201);
    }

    /**
     * 🔹 Tampilkan histori stok berdasarkan ID
     */
    public function show($id)
    {
        $histori = HistoriStok::find($id);
        if (!$histori) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json($histori);
    }
}
