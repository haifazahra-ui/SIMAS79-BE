<?php

namespace App\Http\Controllers;

use App\Models\Pinjamkembali;
use App\Models\Inventaris;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PinjamKembaliController extends Controller
{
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
     * Simpan data peminjaman baru
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_karyawan' => 'required|exists:karyawan,id',
            'id_inventaris' => 'required|exists:inventaris,id_inventaris',
            'tanggal_peminjaman' => 'required|date',
            'tanggal_pengembalian' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

        // INVENTARIS harus tersedia untuk dipinjam
        $inventaris = Inventaris::find($validated['id_inventaris']);
        if (!$inventaris || $inventaris->status !== 'Tersedia') {
            return response()->json([
                'message' => 'Barang ini tidak tersedia untuk dipinjam.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $validated['status'] = 'Dipinjam';
        $validated['tanggal_pengembalian'] = null;

        DB::beginTransaction();
        try {
            $pinjamkembali = Pinjamkembali::create($validated);

            // update inventaris status
            $inventaris->update(['status' => 'Dipinjam']);

            $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);

            DB::commit();

            return response()->json([
                'message' => 'Peminjaman berhasil dibuat.',
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal membuat peminjaman.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update data peminjaman
     * sekarang menerima status yang baru termasuk 'Sedang Diperbaikan'
     */
    public function update(Request $request, $id_peminjaman)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:Dipinjam,Dikembalikan,Sedang Diperbaikan',
            'tanggal_peminjaman' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $pinjamkembali = Pinjamkembali::findOrFail($id_peminjaman);
            $validated = $validator->validated();

            // set tanggal_pengembalian otomatis jika Dikembalikan
            if ($validated['status'] === 'Dipinjam') {
                $validated['tanggal_pengembalian'] = null;
            } elseif ($validated['status'] === 'Dikembalikan') {
                $validated['tanggal_pengembalian'] = Carbon::now()->toDateString();
            } else { // Sedang Diperbaikan
                $validated['tanggal_pengembalian'] = null;
            }

            DB::beginTransaction();

            $oldStatus = $pinjamkembali->status;
            $pinjamkembali->update($validated);

            // sinkron ke inventaris berdasarkan perubahan status
            $inventaris = Inventaris::find($pinjamkembali->id_inventaris);
            if ($inventaris) {
                if ($validated['status'] === 'Dipinjam') {
                    $inventaris->update(['status' => 'Dipinjam']);
                } elseif ($validated['status'] === 'Dikembalikan') {
                    $inventaris->update(['status' => 'Tersedia']);
                } elseif ($validated['status'] === 'Sedang Diperbaikan') {
                    // keep inventaris at 'Permintaan Perbaikan' or set if not already in repair flow
                    if (!in_array($inventaris->status, ['Permintaan Perbaikan','Dalam Perbaikan'])) {
                        $inventaris->update(['status' => 'Permintaan Perbaikan']);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Peminjaman berhasil diperbarui.',
                'data' => $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']),
            ], Response::HTTP_OK);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Peminjaman tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal memperbarui peminjaman.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Hapus data peminjaman (tetap tidak boleh hapus bila masih Dipinjam)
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

            if ($pinjamkembali->status === 'Dipinjam' || $pinjamkembali->status === 'Sedang Diperbaikan') {
                return response()->json([
                    'message' => 'Cannot delete data while item is still borrowed or under repair (status: ' . $pinjamkembali->status . ').',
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
     * Detail (show)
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

    /**
     * Search (by karyawan.nama or inventaris.nama_barang)
     */
    public function search(Request $request)
    {
        $search = $request->input('q');

        if (!$search) {
            return response()->json([
                'message' => 'Parameter pencarian (q) wajib diisi.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $results = Pinjamkembali::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
            ->where(function ($query) use ($search) {
                $query->whereHas('karyawan', function ($q) use ($search) {
                    $q->where('nama', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('inventaris', function ($q) use ($search) {
                    $q->where('nama_barang', 'LIKE', "%{$search}%");
                });
            })
            ->get([
                'id_peminjaman',
                'id_karyawan',
                'id_inventaris',
                'tanggal_peminjaman',
                'tanggal_pengembalian',
                'status',
                'notes'
            ]);

        if ($results->isEmpty()) {
            return response()->json([
                'message' => 'Tidak ada data peminjaman yang cocok dengan pencarian.',
                'data' => [],
            ], Response::HTTP_OK);
        }

        return response()->json([
            'message' => 'Hasil pencarian data peminjaman.',
            'total' => $results->count(),
            'data' => $results->map(function ($item) {
                return [
                    'id_peminjaman' => $item->id_peminjaman,
                    'nama_karyawan' => $item->karyawan?->nama,
                    'nama_barang' => $item->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $item->tanggal_peminjaman,
                    'tanggal_pengembalian' => $item->tanggal_pengembalian,
                    'status' => $item->status,
                    'notes' => $item->notes,
                ];
            }),
        ], Response::HTTP_OK);
    }
}