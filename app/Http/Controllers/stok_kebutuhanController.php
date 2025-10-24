<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stok; 
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

//index
class stok_kebutuhanController extends Controller{
   public function index() {
    
    $stok_kebutuhan = Stok::all();

    return response()->json([
        "message" => "Data stok kebutuhan berhasil diambil",
        "data" => $stok_kebutuhan
    ], Response::HTTP_OK);
   }

//store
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
        'nama_barang' => 'string|max:255',
        'kuantitas' => 'integer',
        'kategori' => 'string|max:100',
        'harga' => 'numeric',
        'tanggal_transaksi' => 'date',
        'dibayar_oleh' => 'string|max:100',
        'notes' => 'string', 
    ]);

    if ($validator->fails()) {
        return response()->json([
            "message" => "Gagal mengubah data stok barang",
            "errors" => $validator->errors()
        ], Response::HTTP_NOT_ACCEPTABLE);
    }

    $validated = $validator->validated();

    try {
        $stok_kebutuhan = Stok::findOrFail($id);
        $stok_kebutuhan->update($validated);
    } catch (\Exception $e) {
        return response()->json([
            "message" => "Terjadi kesalahan saat mengubah data stok barang",
            "error" => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }   
    
    return response()->json([
        "message" => "Data stok barang berhasil diubah",
        "data" => $stok_kebutuhan
    ], Response::HTTP_CREATED);
    }


//show
    public function show($id) {
        try {
            $stok_kebutuhan = Stok::findOrFail($id);

        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat memenampilkan data stok kebutuhan",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
        
        return response()->json([
            "message" => "Data stok kebutuhan berhasil ditampilkan",
            "data" => $stok_kebutuhan
        ], Response::HTTP_OK);
    }


//delete
    public function destroy($id) {
        try {
            $stok_kebutuhan = Stok::findOrFail($id);
            $stok_kebutuhan->delete();
        } catch (\Exception $e) {
            return response()->json([
                "message" => "Terjadi kesalahan saat menghapus data stok kebutuhan",
                "error" => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }   
        
        return response()->json([
            "message" => "Data stok kebutuhan berhasil dihapus",
            "data" => $stok_kebutuhan
        ], Response::HTTP_OK);
    }
}