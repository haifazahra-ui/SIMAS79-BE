<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Pinjamkembali;
use App\Models\KendalaBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class InventarisController extends Controller
{
    /**
     * Menampilkan semua data inventaris (dengan relasi terkait)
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

    /**
     * Menambahkan data inventaris baru
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'tipe' => 'required|string|max:50',
            'no_inventaris' => 'required|string|max:50|unique:inventaris,no_inventaris',
            'kondisi' => 'required|in:baik,rusak',
            // terima status baru juga jika dikirim (tetapi default migration tetap berlaku)
            'status' => 'nullable|in:Tersedia,Dipinjam,Terjual,Tidak Tersedia,Belum Lunas,Permintaan Perbaikan,Dalam Perbaikan',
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

    /**
     * Menampilkan detail inventaris tertentu
     */
    public function show($id)
    {
        $inventaris = Inventaris::with(['peminjaman', 'kendala'])->find($id);

        if (!$inventaris) {
            return response()->json([
                'message' => 'Inventaris tidak ditemukan.'
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'message' => 'Detail inventaris berhasil diambil.',
            'data' => $inventaris
        ], Response::HTTP_OK);
    }

    /**
     * Memperbarui data inventaris
     */
    public function update(Request $request, $id)
{
    $inventaris = Inventaris::find($id);

    if (!$inventaris) {
        return response()->json([
            'message' => 'Inventaris tidak ditemukan.'
        ], Response::HTTP_NOT_FOUND);
    }

    $validator = Validator::make($request->all(), [
        'nama_barang' => 'sometimes|required|string|max:255',
        'tipe' => 'sometimes|required|string|max:50',
        'no_inventaris' => 'sometimes|required|string|max:50|unique:inventaris,no_inventaris,' . $id . ',id_inventaris',
        'kondisi' => 'sometimes|required|in:baik,rusak',
        'status' => 'sometimes|required|in:Tersedia,Dipinjam,Terjual,Tidak Tersedia,Belum Lunas,Permintaan Perbaikan,Dalam Perbaikan',
        'harga' => 'sometimes|required|numeric|min:0',
        'spesifikasi_barang' => 'nullable|string',
        'keterangan' => 'nullable|string',
        'foto' => 'nullable|string|max:255',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Gagal memperbarui inventaris.',
            'errors' => $validator->errors()
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    $data = $validator->validated();

    // VALIDASI STATUS LAMA (dipertahankan)
    if (isset($data['status'])) {
        $currentStatus = $inventaris->status;
        $newStatus = $data['status'];

        if ($currentStatus === 'Terjual' && $newStatus !== 'Terjual') {
            return response()->json(['message' => 'Barang sudah terjual dan tidak dapat diubah statusnya.'], Response::HTTP_BAD_REQUEST);
        }

        if ($currentStatus === 'Dipinjam' && !in_array($newStatus, ['Tersedia', 'Terjual'])) {
            return response()->json(['message' => 'Barang sedang Dipinjam, hanya bisa ubah ke status Tersedia atau Terjual.'], Response::HTTP_BAD_REQUEST);
        }

        if ($currentStatus === 'Tidak Tersedia' && $newStatus !== 'Tersedia') {
            return response()->json(['message' => 'Barang tidak tersedia, hanya bisa diubah ke Tersedia setelah diperbaiki.'], Response::HTTP_BAD_REQUEST);
        }
    } else {
        if (in_array($inventaris->status, ['Dipinjam', 'Terjual'])) {
            return response()->json([
                'message' => 'Barang dengan status ' . $inventaris->status . ' tidak dapat diubah selain statusnya.'
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    DB::beginTransaction();
    try {
        $oldStatus = $inventaris->status;
        $inventaris->update($data);
        $newStatus = $inventaris->status;

        // 🔹 Logic tambahan otomatis sinkron kondisi & kendala_barang
        if (in_array($newStatus, ['Permintaan Perbaikan', 'Dalam Perbaikan'])) {
            $inventaris->update(['kondisi' => 'rusak']);
        } elseif ($newStatus === 'Dipinjam') {
            $inventaris->update(['kondisi' => 'baik']);
        }

        if ($oldStatus !== $newStatus) {
            if ($newStatus === 'Dalam Perbaikan') {
                KendalaBarang::where('id_inventaris', $inventaris->id_inventaris)
                    ->where('status', 'Open')
                    ->update(['status' => 'In progress']);
            } elseif ($newStatus === 'Dipinjam') {
                KendalaBarang::where('id_inventaris', $inventaris->id_inventaris)
                    ->whereIn('status', ['Open', 'In progress'])
                    ->update(['status' => 'Closed']);
            }
        }

        // 🔹 Logic lama sinkronisasi ke tabel PinjamKembali (dipertahankan)
        if ($oldStatus !== $newStatus && $newStatus === 'Dalam Perbaikan') {
            Pinjamkembali::where('id_inventaris', $inventaris->id_inventaris)
                ->whereIn('status', ['Dipinjam','Sedang Diperbaikan'])
                ->update(['status' => 'Sedang Diperbaikan']);
        }

        if ($oldStatus !== $newStatus && $newStatus === 'Dipinjam') {
            $pinjam = Pinjamkembali::where('id_inventaris', $inventaris->id_inventaris)
                ->whereIn('status', ['Sedang Diperbaikan','Dipinjam'])
                ->orderByDesc('id_peminjaman')
                ->first();

            if ($pinjam) {
                $pinjam->update(['status' => 'Dipinjam', 'tanggal_pengembalian' => null]);
            }
        }

        DB::commit();

        return response()->json([
            'message' => 'Inventaris berhasil diperbarui.',
            'data' => $inventaris
        ], Response::HTTP_OK);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Gagal memperbarui inventaris (sinkronisasi).',
            'error' => $e->getMessage(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    /**
     * Menghapus data inventaris
     */
    public function destroy($id)
    {
        $inventaris = Inventaris::find($id);

        if (!$inventaris) {
            return response()->json([
                'message' => 'Inventaris tidak ditemukan.'
            ], Response::HTTP_NOT_FOUND);
        }

        if (in_array($inventaris->status, ['Dipinjam', 'Terjual'])) {
            return response()->json([
                'message' => 'Barang dengan status ' . $inventaris->status . ' tidak dapat dihapus.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $inventaris->delete();

        return response()->json([
            'message' => 'Inventaris berhasil dihapus.'
        ], Response::HTTP_OK);
    }

    /**
     * Pencarian inventaris
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        $data = Inventaris::where('nama_barang', 'like', "%{$query}%")
            ->orWhere('tipe', 'like', "%{$query}%")
            ->get();

        return response()->json([
            'message' => 'Hasil pencarian inventaris.',
            'total' => $data->count(),
            'data' => $data
        ], Response::HTTP_OK);
    }
}