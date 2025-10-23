<?php

namespace App\Http\Controllers;

use App\Models\Pinjamkembali;
<<<<<<< HEAD
use App\Models\Inventaris;
use App\Models\Karyawan;
=======
use App\Constants\ResponseMessage;
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PinjamKembaliController extends Controller
{
<<<<<<< HEAD
    private function updateKaryawanStatus($id_karyawan)
    {
        Karyawan::updateStatusKaryawan($id_karyawan);

    }

=======
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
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
            'message' => ResponseMessage::PINJAM_LIST_SUCCESS,
            'total' => $data->count(),
            'data' => $data,
        ], Response::HTTP_OK);
    }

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
<<<<<<< HEAD
                'message' => 'Validasi gagal.',
=======
                'message' => ResponseMessage::PINJAM_VALIDATION_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();

<<<<<<< HEAD
        $inventaris = Inventaris::find($validated['id_inventaris']);
        if (!$inventaris || $inventaris->status !== 'Tersedia') {
            return response()->json([
                'message' => 'Barang ini tidak tersedia untuk dipinjam.',
            ], Response::HTTP_BAD_REQUEST);
=======
        if ($validated['status'] === 'Dipinjam') {
            $validated['tanggal_pengembalian'] = null;
        } elseif ($validated['status'] === 'Dikembalikan') {
            $validated['tanggal_pengembalian'] = Carbon::now()->toDateString();
        } else {
            $validated['tanggal_pengembalian'] = null;
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
        }

        $validated['status'] = 'Dipinjam';
        $validated['tanggal_pengembalian'] = null;

        DB::beginTransaction();
        try {
<<<<<<< HEAD
            $pinjamkembali = Pinjamkembali::create($validated);

            $inventaris->update(['status' => 'Dipinjam']);

            $this->updateKaryawanStatus($validated['id_karyawan']);

            $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);
=======
            $pinjamkembali = Pinjamkembali::create($validated)->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']);
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)

            DB::commit();

            return response()->json([
<<<<<<< HEAD
                'message' => 'Peminjaman berhasil dibuat.',
                'total' => $pinjamkembali->count(),
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
=======
                'message' => ResponseMessage::PINJAM_CREATE_SUCCESS,
                'data' => $pinjamkembali,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
<<<<<<< HEAD
                'message' => 'Gagal membuat peminjaman.',
=======
                'message' => ResponseMessage::PINJAM_CREATE_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(Request $request, $id_peminjaman)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:Dipinjam,Dikembalikan,Sedang Diperbaikan',
            'tanggal_peminjaman' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
<<<<<<< HEAD
                'message' => 'Validasi gagal.',
=======
                'message' => ResponseMessage::PINJAM_VALIDATION_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $pinjamkembali = Pinjamkembali::findOrFail($id_peminjaman);
            $validated = $validator->validated();

            if ($validated['status'] === 'Dipinjam') {
                $validated['tanggal_pengembalian'] = null;
            } elseif ($validated['status'] === 'Dikembalikan') {
                $validated['tanggal_pengembalian'] = Carbon::now()->toDateString();
            } else {
                $validated['tanggal_pengembalian'] = null;
            }

<<<<<<< HEAD
            DB::beginTransaction();

            $oldStatus = $pinjamkembali->status;
            $pinjamkembali->update($validated);

            $inventaris = Inventaris::find($pinjamkembali->id_inventaris);
            if ($inventaris) {
                if ($validated['status'] === 'Dipinjam') {
                    $inventaris->update(['status' => 'Dipinjam']);
                } elseif ($validated['status'] === 'Dikembalikan') {
                    $inventaris->update(['status' => 'Tersedia']);
                } elseif ($validated['status'] === 'Sedang Diperbaikan') {
                    if (!in_array($inventaris->status, ['Permintaan Perbaikan','Dalam Perbaikan'])) {
                        $inventaris->update(['status' => 'Permintaan Perbaikan']);
                    }
                }
            }

            if ($pinjamkembali->id_karyawan) {
                $this->updateKaryawanStatus($pinjamkembali->id_karyawan);
            }

            DB::commit();

            return response()->json([
                'message' => 'Peminjaman berhasil diperbarui.',
                'total' => $pinjamkembali->count(),
=======
            $pinjamkembali->update($validated);

            return response()->json([
                'message' => ResponseMessage::PINJAM_UPDATE_SUCCESS,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'data' => $pinjamkembali->load(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang']),
            ], Response::HTTP_OK);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => ResponseMessage::PINJAM_NOT_FOUND,
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
<<<<<<< HEAD
                'message' => 'Gagal memperbarui peminjaman.',
=======
                'message' => ResponseMessage::PINJAM_UPDATE_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function destroy($id_peminjaman)
    {
        try {
            $pinjamkembali = Pinjamkembali::find($id_peminjaman);

            if (!$pinjamkembali) {
                return response()->json([
                    'message' => ResponseMessage::PINJAM_NOT_FOUND,
                ], Response::HTTP_NOT_FOUND);
            }

            if (in_array($pinjamkembali->status, ['Dipinjam', 'Sedang Diperbaikan', 'Transaksi Belum Selesai'])) {
                return response()->json([
<<<<<<< HEAD
                    'message' => 'Tidak dapat menghapus data dengan status ' . $pinjamkembali->status . ' karena masih ada transaksi aktif.',
=======
                    'message' => ResponseMessage::PINJAM_ITEM_STILL_BORROWED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                ], Response::HTTP_BAD_REQUEST);
            }

            $id_karyawan = $pinjamkembali->id_karyawan;
            $pinjamkembali->delete();

            if ($id_karyawan) {
                $this->updateKaryawanStatus($id_karyawan);
            }

            return response()->json([
<<<<<<< HEAD
                'message' => 'Data peminjaman berhasil dihapus.',
                'total' => $pinjamkembali->count(),
=======
                'message' => ResponseMessage::PINJAM_DELETE_SUCCESS,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'deleted_id' => $id_peminjaman,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
<<<<<<< HEAD
                'message' => 'Gagal menghapus data peminjaman.',
=======
                'message' => ResponseMessage::PINJAM_DELETE_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function show($id_peminjaman)
    {
        try {
            $pinjamkembali = Pinjamkembali::with(['karyawan:id,nama', 'inventaris:id_inventaris,nama_barang'])
                ->find($id_peminjaman);

            if (!$pinjamkembali) {
                return response()->json([
                    'message' => ResponseMessage::PINJAM_NOT_FOUND,
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
<<<<<<< HEAD
                'message' => 'Successfully fetched peminjaman detail.',
                'total' => $pinjamkembali->count(),
                'data' => [
                    'id_peminjaman' => $pinjamkembali->id_peminjaman,
                    'nama_karyawan' => $pinjamkembali->karyawan?->nama,
                    'nama_barang' => $pinjamkembali->inventaris?->nama_barang,
                    'tanggal_peminjaman' => $pinjamkembali->tanggal_peminjaman,
                    'tanggal_pengembalian' => $pinjamkembali->tanggal_pengembalian,
                    'status' => $pinjamkembali->status,
                    'notes' => $pinjamkembali->notes,
                ],
=======
                'message' => ResponseMessage::PINJAM_DETAIL_SUCCESS,
                'data' => $pinjamkembali,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'message' => ResponseMessage::PINJAM_DETAIL_FAILED,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
<<<<<<< HEAD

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
=======
}
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
