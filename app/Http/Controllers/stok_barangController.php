<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stok; 
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

//index
class stok_barangController extends Controller{
   public function index() {
    
    $stok_barang = Stok::all();

    return response()->json([
        "message" => "Data stok barang berhasil diambil",
        "data" => $stok_barang
    ], Response::HTTP_OK);
   }

//create
   public function store(Request $request) {
    $validator = Validator::make($request->all(), [
        'nama_barang' => 'required|string|max:255',
        'kuantitas' => 'required|integer',
        'kategori' => 'required|string|max:100',
        'harga' => 'required|numeric',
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
        $createdstok_kebutuhan = Stok::create($validated);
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

//update
    public function update(Request $request, $id) {
        $validator = Validator::make($request->all(), [
        'nama_barang' => 'required|string|max:255',
        'kuantitas' => 'required|integer',
        'kategori' => 'required|string|max:100',
        'harga' => 'required|numeric',
        'tanggal_transaksi' => 'required|date',
        'dibayar_oleh' => 'required|string|max:100',
        'notes' => 'nullable|string',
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
        $stok_barang->update($validated);
    } catch (\Exception $e) {
        return response()->json([
            "message" => "Terjadi kesalahan saat mengubah data stok barang",
            "error" => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }   
    
    return response()->json([
        "message" => "Data stok barang berhasil diubah",
        "data" => $stok_barang
    ], Response::HTTP_CREATED);
    }


//show
    public function show($id) {
        try {
            $stok_barang = Stok::findOrFail($id);

        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat memenampilkan data stok barang",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
        
        return response()->json([
            "message" => "Data stok barang berhasil ditampilkan",
            "data" => $stok_barang
        ], Response::HTTP_OK);
    }


//delete
    public function destroy($id) {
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