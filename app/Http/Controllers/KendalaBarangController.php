<?php

namespace App\Http\Controllers;

use App\Models\KendalaBarang;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class KendalaBarangController extends Controller
{
    /**
     * ✅ GET /api/kendala-barang
     * Tampilkan semua data kendala barang, join dengan nama karyawan
     */
    public function index(Request $request)
    {
        $query = KendalaBarang::whereHas('karyawan') // hanya tampilkan yang punya karyawan
            ->with(['karyawan:id,nama']); // ambil kolom nama dari relasi karyawan

        // 🔍 Pencarian (opsional)
        if ($search = $request->query('q')) {
            $query->where(function ($qbuilder) use ($search) {
                $qbuilder->where('nama_barang', 'ILIKE', "%{$search}%")
                         ->orWhere('deskripsi_kendala', 'ILIKE', "%{$search}%");
            });
        }

        $data = $query->orderByDesc('tanggal_kendala')->get();

        // 🧩 Ubah output agar tampil nama_karyawan, bukan id_karyawan
        $data = $data->map(function ($item) {
            return [
                'id' => $item->id,
                'nama_karyawan' => $item->karyawan?->nama,
                'nama_barang' => $item->nama_barang,
                'deskripsi_kendala' => $item->deskripsi_kendala,
                'tanggal_kendala' => $item->tanggal_kendala,
                'created_at' => $item->created_at,
            ];
        });

        return response()->json([
            'message' => 'Successfully fetched kendala barang.',
            'total' => $data->count(),
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * ✅ POST /api/kendala-barang
     * Tambah data baru kendala barang
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_karyawan' => 'required|exists:karyawan,id',
                'nama_barang' => 'required|string|max:100',
                'deskripsi_kendala' => 'nullable|string',
                'tanggal_kendala' => 'nullable|date',
            ]);

            $karyawan = Karyawan::find($validated['id_karyawan']);
            if (!$karyawan) {
                return response()->json([
                    'message' => 'Gagal menambahkan kendala barang.',
                    'errors' => ['id_karyawan' => ['Karyawan tidak ditemukan.']]
                ], Response::HTTP_BAD_REQUEST);
            }

            $kendala = KendalaBarang::create($validated);

            return response()->json([
                'message' => 'Successfully created a new kendala barang.',
                'data' => [
                    'id' => $kendala->id,
                    'nama_karyawan' => $karyawan->nama,
                    'nama_barang' => $kendala->nama_barang,
                    'deskripsi_kendala' => $kendala->deskripsi_kendala,
                    'tanggal_kendala' => $kendala->tanggal_kendala,
                    'created_at' => $kendala->created_at,
                ]
            ], Response::HTTP_CREATED);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Failed creating kendala barang due to validation error.',
                'errors' => $e->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed creating kendala barang.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * ✅ GET /api/kendala-barang/{id}
     * Detail data kendala barang
     */
    public function show($id)
{
    try {
        $kendala = KendalaBarang::with('karyawan:id,nama')->findOrFail($id);

        return response()->json([
            'message' => 'Successfully fetched kendala barang detail.',
            'data' => [
                'id' => $kendala->id,
                'nama_karyawan' => $kendala->karyawan?->nama,
                'nama_barang' => $kendala->nama_barang,
                'deskripsi_kendala' => $kendala->deskripsi_kendala,
                'tanggal_kendala' => $kendala->tanggal_kendala,
                'created_at' => $kendala->created_at,
                'updated_at' => $kendala->updated_at,
            ]
        ], Response::HTTP_OK);
    } catch (ModelNotFoundException $e) {
        return response()->json([
            'message' => 'Data kendala barang tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed fetching kendala barang detail.',
            'error' => $e->getMessage(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    /**
     * ✅ PUT /api/kendala-barang/{id}
     * Update data kendala barang
     */
    public function update(Request $request, $id)
{
    try {
        $kendala = KendalaBarang::with('karyawan')->findOrFail($id);

        $validated = $request->validate([
            'id_karyawan' => 'nullable|exists:karyawan,id',
            'nama_barang' => 'required|string|max:100',
            'deskripsi_kendala' => 'nullable|string',
            'tanggal_kendala' => 'nullable|date',
        ]);

        // 🔹 Update hanya data kendala_barang (bukan nama karyawan)
        $kendala->update([
            'id_karyawan' => $validated['id_karyawan'] ?? $kendala->id_karyawan,
            'nama_barang' => $validated['nama_barang'],
            'deskripsi_kendala' => $validated['deskripsi_kendala'] ?? $kendala->deskripsi_kendala,
            'tanggal_kendala' => $validated['tanggal_kendala'] ?? $kendala->tanggal_kendala,
        ]);

        $kendala->load('karyawan:id,nama');

        return response()->json([
            'message' => 'Successfully updated kendala barang.',
            'data' => [
                'id' => $kendala->id,
                'nama_karyawan' => $kendala->karyawan?->nama,
                'nama_barang' => $kendala->nama_barang,
                'deskripsi_kendala' => $kendala->deskripsi_kendala,
                'tanggal_kendala' => $kendala->tanggal_kendala,
                'updated_at' => $kendala->updated_at,
            ]
        ], Response::HTTP_OK);

    } catch (ModelNotFoundException $e) {
        return response()->json([
            'message' => 'Kendala barang tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'message' => 'Validasi gagal saat mengupdate kendala barang.',
            'errors' => $e->errors(),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed updating kendala barang.',
            'error' => $e->getMessage(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}




    /**
     * ✅ DELETE /api/kendala-barang/{id}
     * Hapus data kendala barang
     */
    public function destroy($id)
    {
        try {
            $kendala = KendalaBarang::findOrFail($id);

            // 🚫 contoh logic tambahan: jangan hapus jika tanggal_kendala hari ini
            if ($kendala->tanggal_kendala === now()->toDateString()) {
                return response()->json([
                    'message' => 'Data kendala hari ini tidak boleh dihapus.',
                ], Response::HTTP_FORBIDDEN);
            }

            $kendala->delete();

            return response()->json([
                'message' => 'Successfully deleted kendala barang.',
            ], Response::HTTP_OK);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Data kendala barang tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed deleting kendala barang.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}