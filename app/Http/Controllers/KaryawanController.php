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

class KaryawanController extends Controller
{
    /**
     * Update status karyawan berdasarkan aktivitas di semua tabel
     */
    private function updateKaryawanStatus($id_karyawan)
    {
        Karyawan::updateStatusKaryawan($id_karyawan);
    }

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
                'message' => 'Successfully fetched all karyawan.',
                'total' => $items->count(),
                'data' => $items,
            ], Response::HTTP_OK);
        }

        $page = $request->query('page', 1);
        $paginator = $query->orderBy('nama')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'message' => 'Successfully fetched karyawan.',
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
            'nama' => 'required|string|max:100',
            'status' => 'nullable|string|in:Inactive',
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar, gunakan NIP lain.',
            'nama.required' => 'Nama wajib diisi.',
            'status.in' => 'Status hanya boleh kosong atau Inactive (tidak boleh Active).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($request->filled('status') && $request->input('status') === 'Active') {
            return response()->json([
                'message' => 'Gagal menambahkan karyawan.',
                'errors' => ['status' => ['Status tidak boleh Active. Default adalah Inactive.']]
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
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
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'nip' => "required|string|max:20|unique:karyawan,nip,{$id}",
        'nama' => 'required|string|max:100',
        'status' => 'nullable|string|in:Inactive', // 🔹 TAMBAH VALIDASI INI
    ], [
        'nip.required' => 'NIP wajib diisi.',
        'nip.unique' => 'NIP sudah digunakan oleh karyawan lain.',
        'nama.required' => 'Nama wajib diisi.',
        'status.in' => 'Status hanya boleh Inactive.', // 🔹 TAMBAH PESAN ERROR
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Validation failed.',
            'errors' => $validator->errors()
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    try {
        $karyawan = Karyawan::findOrFail($id);

        // ✅ Cek jika status Active, tolak update
        if (strtolower($karyawan->status) === 'active') {
            return response()->json([
                'message' => 'Karyawan dengan status Active tidak dapat diedit.'
            ], Response::HTTP_FORBIDDEN);
        }

        // 🔹 PERBAIKAN: Validasi tambahan - tidak boleh ubah status ke Active via update
        if ($request->filled('status') && $request->input('status') === 'Active') {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => ['status' => ['Tidak boleh mengubah status menjadi Active melalui update.']]
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Cek apakah sedang meminjam barang
        $sedangMeminjam = DB::table('peminjaman_pengembalian')
            ->where('id_karyawan', $karyawan->id)
            ->where('status', 'Dipinjam')
            ->exists();

        if ($sedangMeminjam) {
            return response()->json([
                'message' => 'Karyawan ini sedang meminjam barang, tidak dapat mengubah nama atau NIP.'
            ], Response::HTTP_FORBIDDEN);
        }

        // 🔹 PERBAIKAN: Jangan update status dari input user
        $dataToUpdate = $validator->validated();
        unset($dataToUpdate['status']); // 🔒 Hapus status dari data yang diupdate
        
        // ✅ Update hanya nip dan nama, status tetap dari sistem
        $karyawan->update($dataToUpdate);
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