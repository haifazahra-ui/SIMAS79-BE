<?php

namespace App\Http\Controllers;
use App\Models\Pinjamkembali;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class PinjamKembaliController extends Controller
{
    public function index () {
        $pinjamkembali = Pinjamkembali::all();

        return response()->json([
            "message" => "Successfully fetched inventaris.",
            "data" => $pinjamkembali
        ], Response::HTTP_OK);
    }

    public function store (Request $request){
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'nullable|exists:karyawan,id',
            'nama_barang' => 'required|string|max:100',
            'tanggal_peminjaman' => 'required|date',
            'tanggal_pengembalian' => 'nullable|date',
            'status' => 'required|in:Tersedia,Dipinjam,Dikembalikan',
        ]);

        if($validator->fails()) {
            return response()->json([
                "message" => "Failed creating a new pinjamkembali.",
                "errors" => $validator->errors()
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        $validated = $validator->validated();
        try{
        $createdPinjamkembali = Pinjamkembali::create($validated);
        }catch(\Exception $e) { 
            return response()->json([
                "message" => "Failed creating a new pinjamkembali.",
                "error" => $e->getMessage()
            ]);
        }

        return response()->json([
                "message" => "Successfully created a pinjamkembali.",
                "data" => $createdPinjamkembali
            ]);
    }

    public function update(Request $request, $id_peminjaman)
    {
        // 🔍 Validasi input
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'nullable|exists:karyawan,id',
            'nama_barang' => 'required|string|max:100',
            'tanggal_peminjaman' => 'required|date',
            'status' => 'required|in:Tersedia,Dipinjam,Dikembalikan',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $pinjamkembali = Pinjamkembali::findOrFail($id_peminjaman);

            $tanggal_pengembalian = $pinjamkembali->tanggal_pengembalian;

            if ($request->status === 'Dipinjam') {

                $tanggal_pengembalian = null;
            } elseif ($request->status === 'Dikembalikan') {

                $tanggal_pengembalian = Carbon::now()->toDateString();
            } elseif ($request->status === 'Tersedia') {

                $tanggal_pengembalian = null;
            }

            // 🚀 Update data
            $pinjamkembali->update([
                'id_karyawan' => $request->id_karyawan,
                'nama_barang' => $request->nama_barang,
                'tanggal_peminjaman' => $request->tanggal_peminjaman,
                'tanggal_pengembalian' => $tanggal_pengembalian,
                'status' => $request->status,
            ]);

            return response()->json([
                'message' => 'Successfully updated pinjamkembali.',
                'data' => $pinjamkembali
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update pinjamkembali.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function destroy($id_peminjaman)
{
    try {
        $pinjamkembali = Pinjamkembali::find($id_peminjaman);

        if (!$pinjamkembali) {
            return response()->json([
                'message' => 'PinjamKembali not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        if ($pinjamkembali->status === 'Dipinjam') {
            return response()->json([
                'message' => 'Cannot delete data while item is still borrowed (status: Dipinjam).'
            ], Response::HTTP_BAD_REQUEST);
        }

        $pinjamkembali->delete();

        return response()->json([
            'message' => 'Successfully deleted pinjamkembali.',
            'deleted_id' => $id_peminjaman
        ], Response::HTTP_OK);

    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed to delete pinjamkembali.',
            'error' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

public function show($id_peminjaman)
{
    try {
        $pinjamkembali = Pinjamkembali::with('karyawan')->find($id_peminjaman);

        // 🔍 Jika data tidak ditemukan
        if (!$pinjamkembali) {
            return response()->json([
                'message' => 'PinjamKembali not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        // ✅ Jika ditemukan, kirim data detail
        return response()->json([
            'message' => 'Successfully fetched detail pinjamkembali.',
            'data' => $pinjamkembali
        ], Response::HTTP_OK);

    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed to fetch detail.',
            'error' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

}