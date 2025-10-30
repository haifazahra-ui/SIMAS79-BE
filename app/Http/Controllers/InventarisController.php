<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Pinjamkembali;
use App\Models\KendalaBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class InventarisController extends Controller
{

    public function index()
    {
        $data = Inventaris::with(['peminjaman', 'kendala'])->get();

        $data->transform(function($item) {
            if ($item->foto) {
                $item->foto_url = $this->getFotoUrl($item->foto);
            } else {
                $item->foto_url = null;
            }
            return $item;
        });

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
            'kondisi' => 'required|in:Baik,Rusak',

            // ✅ include 'Sudah Diperbaiki' jika ada input status (though default tetap Tersedia)

            'status' => 'nullable|in:Tersedia,Dipinjam,Terjual,Tidak Tersedia,Belum Lunas,Permintaan Perbaikan,Dalam Perbaikan,Sudah Diperbaiki',
            'harga' => 'required|numeric|min:0',
            'spesifikasi_barang' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Gagal menambahkan inventaris.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();
        
        if ($request->hasFile('foto')) {
            try {
                $fotoFilename = $this->uploadFotoToMinio($request->file('foto'));
                $data['foto'] = $fotoFilename;
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Gagal mengupload foto ke MinIO.',
                    'error' => $e->getMessage()
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        } else {
            $data['foto'] = null;
        }

        if (!isset($data['status'])) {
            $data['status'] = 'Tersedia';
        }

        $inventaris = Inventaris::create($data);

        $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);

        return response()->json([
            'message' => 'Inventaris berhasil ditambahkan.',
            'data' => $inventaris
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $inventaris = Inventaris::with(['peminjaman', 'kendala'])->find($id);

        if (!$inventaris) {
            return response()->json([
                'message' => 'Inventaris tidak ditemukan.'
            ], Response::HTTP_NOT_FOUND);
        }

        $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);

        return response()->json([
            'message' => 'Detail inventaris berhasil diambil.',
            'data' => $inventaris
        ], Response::HTTP_OK);
    }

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
            'kondisi' => 'sometimes|required|in:Baik,Rusak',
            'status' => 'sometimes|required|in:Tersedia,Dipinjam,Terjual,Tidak Tersedia,Belum Lunas,Permintaan Perbaikan,Dalam Perbaikan,Sudah Diperbaiki',
            'harga' => 'sometimes|required|numeric|min:0',
            'spesifikasi_barang' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // ✅ UBAH: dari string jadi image
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Gagal memperbarui inventaris.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();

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
            
            if ($request->hasFile('foto')) {

                if ($inventaris->foto) {
                    $this->deleteFotoFromMinio($inventaris->foto);
                }
                
                $fotoFilename = $this->uploadFotoToMinio($request->file('foto'));
                $data['foto'] = $fotoFilename;
            }
            
            $inventaris->update($data);
            $newStatus = $inventaris->status;

            if (in_array($newStatus, ['Permintaan Perbaikan', 'Dalam Perbaikan'])) {
                $inventaris->update(['kondisi' => 'Rusak']);
            } elseif ($newStatus === 'Dipinjam') {
                $inventaris->update(['kondisi' => 'Baik']);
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
                } elseif ($newStatus === 'Sudah Diperbaiki') {
                    KendalaBarang::where('id_inventaris', $inventaris->id_inventaris)
                        ->whereIn('status', ['Open', 'In progress'])
                        ->update(['status' => 'Closed']);

                    Pinjamkembali::where('id_inventaris', $inventaris->id_inventaris)
                        ->whereIn('status', ['Sedang Diperbaikan', 'Dipinjam'])
                        ->orderByDesc('id_peminjaman')
                        ->update(['status' => 'Dipinjam', 'tanggal_pengembalian' => null]);
                }
            }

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

            $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);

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

    public function destroy($id)
{
    $inventaris = Inventaris::find($id);

    if (!$inventaris) {
        return response()->json([
            'message' => 'Inventaris tidak ditemukan.'
        ], Response::HTTP_NOT_FOUND);
    }

    // ✅ Tambahan validasi: status tertentu tidak boleh dihapus

    if (in_array($inventaris->status, ['Dipinjam', 'Permintaan Perbaikan', 'Dalam Perbaikan', 'Belum Lunas'])) {
        return response()->json([
            'message' => 'Inventaris dengan status ' . $inventaris->status . ' tidak dapat dihapus karena sedang dalam proses penggunaan atau perbaikan.'
        ], Response::HTTP_BAD_REQUEST);
    }

    // Tetap pertahankan pengecekan untuk status Terjual
    if ($inventaris->status === 'Terjual') {
        return response()->json([
            'message' => 'Barang yang sudah Terjual tidak dapat dihapus.'
        ], Response::HTTP_BAD_REQUEST);
    }

    if ($inventaris->foto) {
        try {
            $this->deleteFotoFromMinio($inventaris->foto);
        } catch (\Exception $e) {
            Log::error('Gagal hapus foto dari MinIO: ' . $e->getMessage());
        }
    }

    $inventaris->delete();

    return response()->json([
        'message' => 'Inventaris berhasil dihapus.'
    ], Response::HTTP_OK);
}


    public function search(Request $request)
    {
        $query = $request->get('q', '');

        $data = Inventaris::where('nama_barang', 'like', "%{$query}%")
            ->orWhere('tipe', 'like', "%{$query}%")
            ->get();

        $data->transform(function($item) {
            if ($item->foto) {
                $item->foto_url = $this->getFotoUrl($item->foto);
            } else {
                $item->foto_url = null;
            }
            return $item;
        });

        return response()->json([
            'message' => 'Hasil pencarian inventaris.',
            'total' => $data->count(),
            'data' => $data
        ], Response::HTTP_OK);
    }

private function uploadFotoToMinio($file)
{
    $extension = $file->getClientOriginalExtension();
    
    // Format: inventaris_tahun_bulan_tanggal_jam_menit_detik_random
    $now = Carbon::now();
    $filename = 'inventaris_' . 
               $now->format('Y') . '_' .  // tahun
               $now->format('m') . '_' .  // bulan
               $now->format('d') . '_' .  // tanggal
               $now->format('H') . '_' .  // jam
               $now->format('i') . '_' .  // menit
               $now->format('s') . '_' .  // detik
               Str::random(5) . '.' .     // random 5 karakter untuk menghindari duplikat
               $extension;
    
    $path = 'inventaris/' . $filename;
    
    Storage::disk('minio')->put(
        $path,
        file_get_contents($file),
        'public'
    );
    
    return $filename;
}

    /**
     * Hapus foto dari MinIO
     * @param string $filename
     */
    private function deleteFotoFromMinio($filename)
    {
        if (!$filename) {
            return;
        }
        
        $path = 'inventaris/' . $filename;
        
        if (Storage::disk('minio')->exists($path)) {
            Storage::disk('minio')->delete($path);
        }
    }

    private function getFotoUrl($filename)
{
    if (!$filename) {
        return null;
    }

    $endpoint = env('MINIO_ENDPOINT');
    $bucket = env('MINIO_BUCKET'); 
    
    $endpoint = rtrim($endpoint, '/');
    $bucket = ltrim($bucket, '/');
    
    return "{$endpoint}/{$bucket}/inventaris/{$filename}";
}

public function showQrDetail($id)
    {
        $inventaris = Inventaris::with(['peminjaman', 'kendala'])->find($id);

        if (!$inventaris) {
            return response()->json([
                'success' => false,
                'message' => 'Inventaris tidak ditemukan.'
            ], Response::HTTP_NOT_FOUND);
        }

        // Generate foto URL
        $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);

        return response()->json([
            'success' => true,
            'message' => 'Detail inventaris berhasil diambil.',
            'data' => [
                'id_inventaris' => $inventaris->id_inventaris,
                'nama_barang' => $inventaris->nama_barang,
                'tipe' => $inventaris->tipe,
                'no_inventaris' => $inventaris->no_inventaris,
                'kondisi' => $inventaris->kondisi,
                'status' => $inventaris->status,
                'harga' => $inventaris->harga,
                'spesifikasi_barang' => $inventaris->spesifikasi_barang,
                'keterangan' => $inventaris->keterangan,
                'foto_url' => $inventaris->foto_url,
                'scan_time' => now()->format('d/m/Y H:i'),
                'formatted_harga' => 'Rp ' . number_format($inventaris->harga, 0, ',', '.')
            ]
        ], Response::HTTP_OK);
    }
}