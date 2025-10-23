<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Pinjamkembali;
use App\Models\PenjualanAsset;
use App\Models\KendalaBarang;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Constants\ResponseMessage;

class KaryawanController extends Controller
{
<<<<<<< HEAD
    /**
     * Update status karyawan berdasarkan aktivitas di semua tabel
     */
    private function updateKaryawanStatus($id_karyawan)
    {
        Karyawan::updateStatusKaryawan($id_karyawan);
    }

=======
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $q = $request->query('q');
        $query = Karyawan::query();

        if (!empty($q)) {
            $query->where(function ($builder) use ($q) {
                $builder->where('nama', 'ILIKE', "%{$q}%")
                        ->orWhere('nip', 'ILIKE', "%{$q}%");
            });
        }

        if ($request->query('all') == '1') {
            $items = $query->orderBy('nama')->get();
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_LIST_ALL_SUCCESS,
                'total' => $items->count(),
                'data' => $items,
            ], Response::HTTP_OK);
        }

        $page = $request->query('page', 1);
        $paginator = $query->orderBy('nama')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'message' => ResponseMessage::KARYAWAN_LIST_SUCCESS,
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'data' => $paginator->items(),
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nip' => 'required|string|max:20|unique:karyawan,nip',
<<<<<<< HEAD
            'nama' => 'required|string|max:100',
            'status' => 'nullable|string|in:Inactive',
=======
            'nama' => 'required|string|max:100|unique:karyawan,nama',
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar, gunakan NIP lain.',
            'nama.required' => 'Nama wajib diisi.',
<<<<<<< HEAD
            'status.in' => 'Status hanya boleh kosong atau Inactive (tidak boleh Active).',
=======
            'nama.unique' => 'Nama karyawan sudah terdaftar.',
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
        ]);

        if ($validator->fails()) {
            return response()->json([
<<<<<<< HEAD
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($request->filled('status') && $request->input('status') === 'Active') {
            return response()->json([
                'message' => 'Gagal menambahkan karyawan.',
                'errors' => ['status' => ['Status tidak boleh Active. Default adalah Inactive.']]
=======
                'message' => ResponseMessage::KARYAWAN_ALREADY_EXISTS,
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $karyawan = Karyawan::create($validator->validated());

            return response()->json([
                'message' => ResponseMessage::KARYAWAN_CREATE_SUCCESS,
                'data' => $karyawan
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_CREATE_FAILED,
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_ACCEPTABLE);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'nip' => "required|string|max:20|unique:karyawan,nip,{$id}",
            'nama' => "required|string|max:100|unique:karyawan,nama,{$id}",
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan oleh karyawan lain.',
            'nama.required' => 'Nama wajib diisi.',
            'nama.unique' => 'Nama sudah digunakan oleh karyawan lain.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_VALIDATION_FAILED,
                'errors' => $validator->errors()
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
<<<<<<< HEAD
            $data = $validator->validated();
            $data['status'] = 'Inactive';

            $karyawan = Karyawan::create($data);
            $this->updateKaryawanStatus($karyawan->id);
            
            return response()->json([
                'message' => 'Successfully created a new karyawan.',
                'total' => $karyawan->count(),
                'data' => $karyawan
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed creating a new karyawan.',
=======
            $karyawan = Karyawan::findOrFail($id);

            $sedangMeminjam = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->where('status', 'Dipinjam')
                ->exists();

            if ($sedangMeminjam) {
                return response()->json([
                    'message' => ResponseMessage::KARYAWAN_STILL_BORROWING_UPDATE
                ], Response::HTTP_FORBIDDEN);
            }

            $karyawan->update($validator->validated());

            return response()->json([
                'message' => ResponseMessage::KARYAWAN_UPDATE_SUCCESS,
                'data' => $karyawan
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_UPDATE_FAILED,
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function destroy($id)
    {
        try {
            $karyawan = Karyawan::findOrFail($id);

            $sedangMeminjam = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->where('status', 'Dipinjam')
                ->exists();

            if ($sedangMeminjam) {
                return response()->json([
                    'message' => ResponseMessage::KARYAWAN_STILL_BORROWING
                ], Response::HTTP_FORBIDDEN);
            }

            $karyawan->delete();

            return response()->json([
                'message' => ResponseMessage::KARYAWAN_DELETE_SUCCESS,
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_NOT_FOUND,
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_DELETE_FAILED,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function show($id)
    {
        try {
            $karyawan = Karyawan::findOrFail($id);

            $peminjaman = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->select('id_peminjaman', 'nama_barang', 'tanggal_peminjaman', 'tanggal_pengembalian', 'status')
                ->get();

            return response()->json([
                'message' => ResponseMessage::KARYAWAN_DETAIL_SUCCESS,
                'data' => [
                    'karyawan' => $karyawan,
                    'riwayat_peminjaman' => $peminjaman
                ]
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_NOT_FOUND
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => ResponseMessage::KARYAWAN_DETAIL_FAILED,
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
<<<<<<< HEAD

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'nip' => "required|string|max:20|unique:karyawan,nip,{$id}",
            'nama' => 'required|string|max:100',
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan oleh karyawan lain.',
            'nama.required' => 'Nama wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $karyawan = Karyawan::findOrFail($id);

            $sedangMeminjam = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->where('status', 'Dipinjam')
                ->exists();

            if ($sedangMeminjam) {
                return response()->json([
                    'message' => 'Karyawan ini sedang meminjam barang, tidak dapat mengubah nama atau NIP.'
                ], Response::HTTP_FORBIDDEN);
            }

            $karyawan->update($validator->validated());
            $this->updateKaryawanStatus($karyawan->id);

            return response()->json([
                'message' => 'Successfully updated karyawan.',
                'total' => $karyawan->count(),
                'data' => $karyawan
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update karyawan.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function destroy($id)
    {
        try {
            $karyawan = Karyawan::findOrFail($id);

            if ($karyawan->status === 'Active') {
                return response()->json([
                    'message' => 'Tidak dapat menghapus karyawan dengan status Active. Karyawan sedang dalam aktivitas (peminjaman, penjualan, atau kendala aktif).'
                ], Response::HTTP_FORBIDDEN);
            }

            $adaPinjamAtauPerbaikan = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Dipinjam', 'Sedang Diperbaikan'])
                ->exists();

            $adaPenjualanAktif = DB::table('penjualan_asset')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Transaksi Belum Selesai'])
                ->exists();

            $adaKendalaAktif = DB::table('kendala_barang')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Open', 'In progress'])
                ->exists();

            if ($adaPinjamAtauPerbaikan || $adaPenjualanAktif || $adaKendalaAktif) {
                return response()->json([
                    'message' => 'Karyawan ini sedang terlibat dalam aktivitas (peminjaman, penjualan, atau kendala aktif), sehingga tidak dapat dihapus.'
                ], Response::HTTP_FORBIDDEN);
            }

            $karyawan->delete();

            return response()->json([
                'message' => 'Karyawan berhasil dihapus.'
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Karyawan tidak ditemukan.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal menghapus karyawan.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function show($id)
    {
        try {
            $karyawan = Karyawan::findOrFail($id);

        $peminjaman = DB::table('peminjaman_pengembalian as pp')
            ->join('inventaris as i', 'pp.id_inventaris', '=', 'i.id_inventaris')
            ->where('pp.id_karyawan', $karyawan->id)
            ->select(
                'pp.id_peminjaman',
                'i.nama_barang as nama_barang',
                'pp.tanggal_peminjaman',
                'pp.tanggal_pengembalian',
                'pp.status'
                )
            ->get();

            $this->updateKaryawanStatus($karyawan->id);
            $karyawan->refresh();
            
            return response()->json([
                'message' => 'Successfully fetched karyawan detail.',
                'data' => [
                    'karyawan' => $karyawan,
                    'riwayat_peminjaman' => $peminjaman
                ]
            ], Response::HTTP_OK);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Karyawan not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch karyawan detail.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
=======
}
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
