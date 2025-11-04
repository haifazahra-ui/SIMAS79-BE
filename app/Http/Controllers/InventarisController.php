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

    $data->transform(function ($item) {
        $item->foto_url = $item->foto ? $this->getFotoUrl($item->foto) : null;

        // pastikan harga numeric (handle jika masih string)
        $harga = is_numeric($item->harga)
            ? (float) $item->harga
            : (float) preg_replace('/[^\d]/', '', $item->harga);

        $item->harga = (float) $harga;

        // ✅ format tampilan tabel (2.000,00)
        $item->formatted_harga = number_format($item->harga, 2, ',', '.');

        // ✅ format dengan "Rp" tanpa ,00 (untuk tampilan yang ringkas)
        $item->formatted_harga_rp = 'Rp ' . number_format($item->harga, 0, ',', '.');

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
            'status' => 'nullable|in:Tersedia,Dipinjam,Terjual,Tidak Tersedia,Belum Lunas,Permintaan Perbaikan,Dalam Perbaikan,Sudah Diperbaiki',
            'harga' => 'required',
            'spesifikasi_barang' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ], [
            'harga.required' => 'Harga wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Gagal menambahkan inventaris.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();

        // normalisasi harga
        if (isset($data['harga'])) {
            $normalized = preg_replace('/[^\d]/', '', (string) $data['harga']);
            $data['harga'] = $normalized === '' ? 0 : (int) $normalized;
        }

// upload foto
if ($request->hasFile('foto')) {
    try {
        $filename = $this->uploadFotoToMinio($request->file('foto'));
        $data['foto'] = $filename;

        // log untuk debugging (optional)
        Log::info('Foto berhasil diupload ke MinIO', ['filename' => $filename]);

    } catch (\Exception $e) {
        Log::error('Gagal upload foto ke MinIO', ['error' => $e->getMessage()]);
        return response()->json([
            'message' => 'Gagal mengupload foto ke MinIO.',
            'error' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
} else {
    Log::warning('Tidak ada file foto dikirim dari request.');
    $data['foto'] = null;
}


        $data['status'] = $data['status'] ?? 'Tersedia';

        $inventaris = Inventaris::create($data);
        $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);
        $inventaris->formatted_harga = number_format($inventaris->harga, 0, ',', '.');
        $inventaris->formatted_harga_rp = 'Rp ' . $inventaris->formatted_harga;

        return response()->json([
            'message' => 'Inventaris berhasil ditambahkan.',
            'total' => $inventaris->count(),
            'data' => $inventaris
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $inventaris = Inventaris::with(['peminjaman', 'kendala'])->find($id);

        if (!$inventaris) {
            return response()->json(['message' => 'Inventaris tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $inventaris->foto_url = $this->getFotoUrl($inventaris->foto);
        $inventaris->formatted_harga = number_format($inventaris->harga, 0, ',', '.');
        $inventaris->formatted_harga_rp = 'Rp ' . $inventaris->formatted_harga;

        return response()->json([
            'message' => 'Detail inventaris berhasil diambil.',
            'total' => $inventaris->count(),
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
            'harga' => 'sometimes|required', // accept formatted or numeric
            'spesifikasi_barang' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Gagal memperbarui inventaris.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();

        // jika ada harga, normalisasi
        if (isset($data['harga'])) {
            $raw = $data['harga'];
            $normalized = preg_replace('/[^\d]/', '', (string)$raw);
            $data['harga'] = $normalized === '' ? 0 : (int)$normalized;
        }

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
                    // Tutup kendala
                    KendalaBarang::where('id_inventaris', $inventaris->id_inventaris)
                        ->whereIn('status', ['Open', 'In progress'])
                        ->update(['status' => 'Closed']);

                    // Ubah kondisi menjadi Baik
                    $inventaris->update(['kondisi' => 'Baik']);

                    // Ubah status peminjaman terakhir menjadi Dipinjam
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
            $inventaris->formatted_harga = isset($inventaris->harga) ? number_format($inventaris->harga, 0, ',', '.') : null;

            return response()->json([
                'message' => 'Inventaris berhasil diperbarui.',
                'total' => $inventaris->count(),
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

        if (in_array($inventaris->status, ['Dipinjam', 'Permintaan Perbaikan', 'Dalam Perbaikan', 'Belum Lunas'])) {
            return response()->json([
                'message' => 'Inventaris dengan status ' . $inventaris->status . ' tidak dapat dihapus karena sedang dalam proses penggunaan atau perbaikan.'
            ], Response::HTTP_BAD_REQUEST);
        }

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
            'message' => 'Inventaris berhasil dihapus.',
            'total' => $inventaris->count(),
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
            $item->formatted_harga = isset($item->harga) ? number_format($item->harga, 0, ',', '.') : null;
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
    
    $now = Carbon::now();
    $filename = 'inventaris_' . 
               $now->format('Y') . '_' .
               $now->format('m') . '_' .
               $now->format('d') . '_' .
               $now->format('H') . '_' .
               $now->format('i') . '_' .
               $now->format('s') . '_' .
               Str::random(5) . '.' .
               $extension;
    
    $path = 'inventaris/' . $filename;
    
    Storage::disk('minio')->put(
        $path,
        file_get_contents($file),
        'public'
    );
    
    return $filename;
}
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

    // Ambil konfigurasi dari filesystems.php
    $endpoint = rtrim(config('filesystems.disks.minio.endpoint'), '/');
    $bucket = config('filesystems.disks.minio.bucket');

    // Pastikan endpoint mengandung protokol
    if (!preg_match('/^https?:\/\//', $endpoint)) {
        $endpoint = 'https://' . $endpoint;
    }

    // Bentuk URL lengkap ke file di bucket MinIO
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