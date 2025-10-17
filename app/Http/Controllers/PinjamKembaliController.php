<?php

namespace App\Http\Controllers;

use App\Models\Pinjamkembali;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class PinjamKembaliController extends Controller
{
    /**
     * 🔹 Tampilkan semua data peminjaman
     */
    public function index()
    {
        $pinjamkembali = Pinjamkembali::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
            ->orderByDesc('tanggal_peminjaman')
            ->get();

        $data = $pinjamkembali->map(function ($item) {
            return [
                'id_peminjaman' => $item->id_peminjaman,
                'nama_karyawan' => $item->karyawan?->nama,
                'nama_barang' => $item->inventaris?->nama_barang,
                'tanggal_peminjaman' => $item->tanggal_peminjaman,
                'tanggal_pengembalian' => $item->tanggal_pengembalian,
                'status' => $item->status,
                'notes' => $item->notes,
            ];
        });

        return response()->json([
            'message' => 'Successfully fetched peminjaman data.',
            'total' => $data->count(),
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * 🔹 Simpan data peminjaman baru
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal_peminjaman' => 'required|date',
            'tanggal_pengembalian' => 'nullable|date',
            'status' => 'required|in:Tersedia,Dipinjam,Dikembalikan',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal saat menambahkan data peminjaman.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        // 🔹 Logic tambahan: kontrol tanggal_pengembalian sesuai status
        if ($validated['status'] === 'Dipinjam') {
            $validated['tanggal_pengembalian'] = null;
        } elseif ($validated['status'] === 'Dikembalikan') {
            $validated['tanggal_pengembalian'] = Carbon::now()->toDateString();
        } else {
            $validated['tanggal_pengembalian'] = null;
        }

        try {
            $pinjamkembali = Pinjamkembali::create($validated);
            $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);

            return response()->json([
                'message' => 'Successfully created a new peminjaman.',
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'tanggal_pengembalian' => $pinjamkembali->tanggal_pengembalian,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed creating a new peminjaman.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * 🔹 Update data peminjaman
     */
    public function update(Request $request, $id_peminjaman)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'nullable|exists:karyawan,id',
            'id_inventaris' => 'nullable|exists:inventaris,id_inventaris',
            'tanggal_peminjaman' => 'required|date',
            'status' => 'required|in:Tersedia,Dipinjam,Dikembalikan',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal saat mengupdate data.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $pinjamkembali = Pinjamkembali::findOrFail($id_peminjaman);

            $validated = $validator->validated();

            // 🔹 Logic tambahan: pastikan aturan status sesuai
            if ($validated['status'] === 'Dipinjam') {
                $validated['tanggal_pengembalian'] = null;
            } elseif ($validated['status'] === 'Dikembalikan') {
                $validated['tanggal_pengembalian'] = Carbon::now()->toDateString();
            } else {
                $validated['tanggal_pengembalian'] = null;
            }

            $pinjamkembali->update([
                'id_karyawan' => $validated['id_karyawan'] ?? $pinjamkembali->id_karyawan,
                'id_inventaris' => $validated['id_inventaris'] ?? $pinjamkembali->id_inventaris,
                'tanggal_peminjaman' => $validated['tanggal_peminjaman'],
                'tanggal_pengembalian' => $validated['tanggal_pengembalian'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? $pinjamkembali->notes,
            ]);

            $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);

            return response()->json([
                'message' => 'Successfully updated peminjaman.',
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'tanggal_pengembalian' => $pinjamkembali->tanggal_pengembalian,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
            ], Response::HTTP_OK);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json([
                'message' => 'Peminjaman tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed updating peminjaman.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * 🔹 Hapus data peminjaman
     */
    public function destroy($id_peminjaman)
    {
        try {
            $pinjamkembali = Pinjamkembali::find($id_peminjaman);

            if (!$pinjamkembali) {
                return response()->json([
                    'message' => 'Peminjaman tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND);
            }

            if ($pinjamkembali->status === 'Dipinjam') {
                return response()->json([
                    'message' => 'Cannot delete data while item is still borrowed (status: Dipinjam).',
                ], Response::HTTP_BAD_REQUEST);
            }

            $pinjamkembali->delete();

            return response()->json([
                'message' => 'Successfully deleted peminjaman.',
                'deleted_id' => $id_peminjaman,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed deleting peminjaman.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * 🔹 Detail (show)
     */
    public function show($id_peminjaman)
    {
        try {
            $pinjamkembali = Pinjamkembali::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
                ->find($id_peminjaman);

            if (!$pinjamkembali) {
                return response()->json([
                    'message' => 'Peminjaman tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'message' => 'Successfully fetched peminjaman detail.',
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'tanggal_pengembalian' => $pinjamkembali->tanggal_pengembalian,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed fetching peminjaman detail.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}