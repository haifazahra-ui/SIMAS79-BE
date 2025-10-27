<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\HistoriStok;
use Illuminate\Support\Facades\Validator;

class HistoriStokController extends Controller
{
    // Ambil semua histori stok
    public function index()
    {
        $data = HistoriStok::with('stokBarang')->latest()->get();
        return response()->json($data);
    }

    // Tambah histori stok baru
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_barang' => 'required|integer|exists:stok,id_barang',
            'tipe' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'tanggal_kejadian' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $data = HistoriStok::create($validator->validated());
        return response()->json(['message' => 'Histori stok berhasil ditambahkan', 'data' => $data], 201);
    }

    // Detail histori stok
    public function show($id)
    {
        $data = HistoriStok::with('stokBarang')->find($id);
        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }
        return response()->json($data);
    }

    // Hapus histori stok
    public function destroy($id)
    {
        $data = HistoriStok::find($id);
        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $data->delete();
        return response()->json(['message' => 'Data berhasil dihapus']);
    }
}
