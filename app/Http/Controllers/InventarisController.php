<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Response;

class InventarisController extends Controller
{
    /**
     * 🔹 Menampilkan semua data inventaris (dengan relasi terkait)
     */
    public function index()
    {
        $data = Inventaris::with(['peminjaman', 'kendala'])->get();

        return response()->json([
            'message' => 'Daftar inventaris berhasil diambil.',
            'total' => $data->count(),
            'data' => $data
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'tipe' => 'required|string|max:50',
            'no_inventaris' => 'required|string|max:50|unique:inventaris,no_inventaris',
            'kondisi' => 'required|in:baik,rusak',
            'status' => 'required|in:Tersedia,Dipinjam,Terjual,Tidak tersedia',
            'harga' => 'required|numeric|min:0',
            'spesifikasi_barang' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Gagal menambahkan inventaris.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $inventaris = Inventaris::create($validator->validated());

        return response()->json([
            'message' => 'Inventaris berhasil ditambahkan.',
            'data' => $inventaris
        ], Response::HTTP_CREATED);
    }
}