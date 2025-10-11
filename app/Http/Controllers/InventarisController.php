<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Inventaris;
use Illuminate\Support\Facades\Validator;
class InventarisController extends Controller
{
    public function index () {
        $inventaris = Inventaris::all();

        return response()->json([
            "message" => "Successfully fetched inventaris.",
            "data" => $inventaris
        ], Response::HTTP_OK);
    }

    public function store (Request $request){
         $validator = Validator::make($request->all(), [
        'id_inventaris' => 'required|integer|unique:inventaris,id_inventaris',
        'nama_barang' => 'required|string|max:255',
        'tipe' => 'required|string|max:50',
        'no_inventaris' => 'required|string|max:50|unique:inventaris,no_inventaris',
        'kondisi' => 'required|in:baik,rusak',
        'status' => 'required|in:tersedia,dipinjam,dikembalikan',
        'harga' => 'required|numeric|min:0',
        'spesifikasi_barang' => 'nullable|string',
        'keterangan' => 'nullable|string',
        'last_check_notes' => 'nullable|string',
        'last_check_date' => 'nullable|date',
        'kode_qr' => 'nullable|string|max:255',
        ]);

        if($validator->fails()) {
            return response()->json([
                "message" => "Failed creating a new inventaris.",
                "errors" => $validator->errors()
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        $validated = $validator->validated();
        try{
        $createdInventaris = Inventaris::create($validated);
        }catch(\Exception $e) { 
            return response()->json([
                "message" => "Failed creating a new inventaris.",
                "error" => $e->getMessage()
            ]);
        }

        return response()->json([
                "message" => "Successfully created a inventaris.",
                "data" => $createdInventaris
            ]);
    }
}