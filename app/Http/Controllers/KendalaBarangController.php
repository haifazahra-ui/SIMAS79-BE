<?php

namespace App\Http\Controllers;

use App\Models\KendalaBarang;
use App\Models\Pinjamkembali;
use App\Models\Inventaris;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class KendalaBarangController extends Controller
{
    public function index(Request $request)
    {
        $query = KendalaBarang::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);

        if ($search = $request->query('q')) {
            $query->whereHas('inventaris', function ($qbuilder) use ($search) {
                $qbuilder->where('nama_barang', 'ILIKE', "%{$search}%");
            })->orWhere('deskripsi_kendala', 'ILIKE', "%{$search}%");
        }

        $data = $query->orderByDesc('tanggal_kendala')->get();

        $data = $data->map(function ($item) {
            return [
                'id' => $item->id,
                'nama_karyawan' => $item->karyawan?->nama,
                'nama_barang' => $item->inventaris?->nama_barang,
                'deskripsi_kendala' => $item->deskripsi_kendala,
                'tanggal_kendala' => $item->tanggal_kendala,
                'status' => $item->status,
                'created_at' => $item->created_at,
            ];
        });

        return response()->json([
            'message' => 'Successfully fetched kendala barang.',
            'total' => $data->count(),
            'data' => $data,
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_karyawan' => 'required|exists:karyawan,id',
                'id_inventaris' => 'required|exists:inventaris,id_inventaris',
                'deskripsi_kendala' => 'nullable|string',
                'tanggal_kendala' => 'nullable|date',
            ]);

            // ✅ Guard: hanya boleh menambah kendala jika inventaris sedang Dipinjam
            $inventaris = Inventaris::find($validated['id_inventaris']);
            if (!$inventaris) {
                return response()->json(['message' => 'Inventaris tidak ditemukan.'], Response::HTTP_NOT_FOUND);
            }
            if ($inventaris->status !== 'Dipinjam') {
                return response()->json(['message' => 'Kendala hanya dapat ditambahkan untuk barang yang sedang Dipinjam.'], Response::HTTP_BAD_REQUEST);
            }

            DB::beginTransaction();

            // Tambah kendala default status = Open
            $kendala = KendalaBarang::create([
                'id_karyawan' => $validated['id_karyawan'],
                'id_inventaris' => $validated['id_inventaris'],
                'deskripsi_kendala' => $validated['deskripsi_kendala'] ?? null,
                'tanggal_kendala' => $validated['tanggal_kendala'] ?? now()->toDateString(),
                'status' => 'Open',
            ]);

            // 🔹 Tambahan logic sinkronisasi otomatis
            if ($inventaris) {
                $inventaris->update([
                    'status' => 'Permintaan Perbaikan',
                    'kondisi' => 'Rusak'
                ]);
            }

            // 🔹 Peminjaman otomatis jadi Sedang Diperbaikan
            Pinjamkembali::where('id_karyawan', $validated['id_karyawan'])
                ->where('id_inventaris', $validated['id_inventaris'])
                ->where('status', 'Dipinjam')
                ->update(['status' => 'Sedang Diperbaikan']);

            DB::commit();

            return response()->json([
                'message' => 'Kendala barang berhasil ditambahkan.',
                'data' => $kendala
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal menambahkan kendala barang.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detail
     */
    public function show($id)
    {
        try {
            $kendala = KendalaBarang::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
                ->findOrFail($id);

            return response()->json([
                'message' => 'Successfully fetched kendala barang detail.',
                'data' => [
                    'id' => $kendala->id,
                    'nama_karyawan' => $kendala->karyawan?->nama,
                    'nama_barang' => $kendala->inventaris?->nama_barang,
                    'deskripsi_kendala' => $kendala->deskripsi_kendala,
                    'tanggal_kendala' => $kendala->tanggal_kendala,
                    'status' => $kendala->status,
                    'created_at' => $kendala->created_at,
                    'updated_at' => $kendala->updated_at,
                ]
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Data kendala barang tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Update kendala:
     * - jika status berubah, sinkron ke inventaris & peminjaman:
     *   Open  -> peminjaman = Sedang Diperbaikan, inventaris = Permintaan Perbaikan
     *   In progress -> inventaris = Dalam Perbaikan, peminjaman = Sedang Diperbaikan
     *   Closed -> inventaris = Dipinjam (atau Tersedia jika peminjaman sudah selesai?), peminjaman = Dipinjam
     */
    public function update(Request $request, $id)
    {
        try {
            $kendala = KendalaBarang::findOrFail($id);

            $validated = $request->validate([
                'id_karyawan' => 'nullable|exists:karyawan,id',
                'id_inventaris' => 'nullable|exists:inventaris,id_inventaris',
                'deskripsi_kendala' => 'nullable|string',
                'tanggal_kendala' => 'nullable|date',
                'status' => 'nullable|in:Open,In progress,Closed',
            ]);

            DB::beginTransaction();

            $oldStatus = $kendala->status;
            $kendala->update($validated);
            $newStatus = $kendala->status;

            // sinkron berdasarkan status kendala
            $inventaris = Inventaris::find($kendala->id_inventaris);
            // ambil peminjaman aktif terkait (karyawan & inventaris)
            $pinjam = Pinjamkembali::where('id_karyawan', $kendala->id_karyawan)
                ->where('id_inventaris', $kendala->id_inventaris)
                ->whereIn('status', ['Dipinjam','Sedang Diperbaikan'])
                ->orderByDesc('id_peminjaman')
                ->first();

            if ($newStatus === 'Open') {
                // tetap pastikan peminjaman = Sedang Diperbaikan, inventaris = Permintaan Perbaikan
                if ($pinjam) {
                    $pinjam->update(['status' => 'Sedang Diperbaikan']);
                }
                if ($inventaris && !in_array($inventaris->status, ['Permintaan Perbaikan','Dalam Perbaikan'])) {
                    $inventaris->update(['status' => 'Permintaan Perbaikan']);
                }
            } elseif ($newStatus === 'In progress') {
                // inventaris -> Dalam Perbaikan, peminjaman -> Sedang Diperbaikan
                if ($inventaris) {
                    $inventaris->update(['status' => 'Dalam Perbaikan']);
                }
                if ($pinjam) {
                    $pinjam->update(['status' => 'Sedang Diperbaikan']);
                }
            } elseif ($newStatus === 'Closed') {
                // close: set kendala closed already; set inventaris -> Dipinjam (per spec)
                if ($inventaris) {
                    $inventaris->update(['status' => 'Dipinjam']);
                }
                if ($pinjam) {
                    $pinjam->update(['status' => 'Dipinjam', 'tanggal_pengembalian' => null]);
                }
            }

            DB::commit();

            $kendala->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);

            return response()->json([
                'message' => 'Successfully updated kendala barang.',
                'data' => [
                    'id' => $kendala->id,
                    'nama_karyawan' => $kendala->karyawan?->nama,
                    'nama_barang' => $kendala->inventaris?->nama_barang,
                    'deskripsi_kendala' => $kendala->deskripsi_kendala,
                    'tanggal_kendala' => $kendala->tanggal_kendala,
                    'status' => $kendala->status,
                    'updated_at' => $kendala->updated_at,
                ]
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Kendala barang tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan internal.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

public function destroy($id)
{
    try {
        $kendala = KendalaBarang::findOrFail($id);

        // 🔹 Tambahan: tidak bisa hapus jika status masih Open atau In progress
        if (in_array($kendala->status, ['Open', 'In progress'])) {
            return response()->json([
                'message' => 'Kendala dengan status Open atau In progress tidak dapat dihapus karena masih dalam proses perbaikan.'
            ], 403);
        }

        $kendala->delete();

        return response()->json([
            'message' => 'Kendala barang berhasil dihapus.'
        ], 200);
    } catch (ModelNotFoundException $e) {
        return response()->json([
            'message' => 'Data kendala barang tidak ditemukan.'
        ], 404);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Gagal menghapus kendala barang.',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    /**
     * Ambil daftar inventaris yang sedang dipinjam oleh karyawan tertentu
     * Dipakai untuk dropdown dinamis di frontend
     */
    public function availableInventaris($id_karyawan)
{
    $inventaris = Pinjamkembali::where('id_karyawan', $id_karyawan)
        ->where('status', 'Dipinjam')
        ->with('inventaris:id_inventaris,nama_barang')
        ->get()
        ->pluck('inventaris')
        ->filter() // hindari null jika ada data rusak
        ->unique('id_inventaris')
        ->values();

    return response()->json([
        'message' => 'Daftar barang yang sedang dipinjam oleh karyawan ini.',
        'data' => $inventaris,
    ], 200);
}


    /**
     * Ambil daftar karyawan yang sedang meminjam (dipakai di dropdown dropdown karyawan)
     */
    public function availableKaryawan()
    {
        $karyawan = Pinjamkembali::where('status', 'Dipinjam')
            ->with('karyawan:id,nama')
            ->get()
            ->pluck('karyawan')
            ->unique('id')
            ->values();

        return response()->json([
            'message' => 'Daftar karyawan yang sedang meminjam barang.',
            'data' => $karyawan,
        ]);
    }

    
}