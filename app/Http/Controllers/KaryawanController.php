<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class KaryawanController extends Controller
{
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
        // ✅ Validasi dasar
        $validator = Validator::make($request->all(), [
            'nip' => 'required|string|max:20|unique:karyawan,nip',
            'nama' => 'required|string|max:100|unique:karyawan,nama',
            'status' => 'nullable|string|in:Inactive', // hanya boleh kosong atau "Inactive"
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar, gunakan NIP lain.',
            'nama.required' => 'Nama wajib diisi.',
            'nama.unique' => 'Nama karyawan sudah terdaftar.',
            'status.in' => 'Status hanya boleh kosong atau Inactive (tidak boleh Active).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // 🚫 Jika user mencoba kirim status "Active"
        if ($request->filled('status') && $request->input('status') === 'Active') {
            return response()->json([
                'message' => 'Gagal menambahkan karyawan.',
                'errors' => ['status' => ['Status tidak boleh Active. Default adalah Inactive.']]
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            // default status Inactive
            $data = $validator->validated();
            $data['status'] = 'Inactive';

            $karyawan = Karyawan::create($data);
            $this->updateKaryawanStatus($karyawan->id);
            
            return response()->json([
                'message' => 'Successfully created a new karyawan.',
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
            'nama' => "required|string|max:100|unique:karyawan,nama,{$id}",
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan oleh karyawan lain.',
            'nama.required' => 'Nama wajib diisi.',
            'nama.unique' => 'Nama sudah digunakan oleh karyawan lain.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $karyawan = Karyawan::findOrFail($id);

            // 🚫 Tidak boleh ubah data jika sedang meminjam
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

            // 1️⃣ Cek apakah karyawan sedang meminjam atau dalam perbaikan
            $adaPinjamAtauPerbaikan = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Dipinjam', 'Sedang Diperbaiki'])
                ->exists();

            // 2️⃣ Cek apakah karyawan punya transaksi penjualan yang belum selesai
            $adaPenjualanAktif = DB::table('penjualan_asset')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Transaksi Belum Selesai'])
                ->exists();

            // 3️⃣ Cek apakah karyawan punya kendala yang masih aktif
            $adaKendalaAktif = DB::table('kendala_barang')
                ->where('id_karyawan', $karyawan->id)
                ->whereIn('status', ['Open', 'In progress'])
                ->exists();

            // 🚫 Jika ada salah satu kondisi aktif, larang penghapusan
            if ($adaPinjamAtauPerbaikan || $adaPenjualanAktif || $adaKendalaAktif) {
                return response()->json([
                    'message' => 'Karyawan ini sedang terlibat dalam aktivitas (peminjaman, penjualan, atau kendala aktif), sehingga tidak dapat dihapus.'
                ], Response::HTTP_FORBIDDEN);
            }

            // ✅ Jika aman, hapus data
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

            $peminjaman = DB::table('peminjaman_pengembalian')
                ->where('id_karyawan', $karyawan->id)
                ->select('id_peminjaman', 'nama_barang', 'tanggal_peminjaman', 'tanggal_pengembalian', 'status')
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

    private function updateKaryawanStatus($karyawanId)
    {
        $adaPinjamAktif = DB::table('peminjaman_pengembalian')
            ->where('id_karyawan', $karyawanId)
            ->where('status', 'Dipinjam')
            ->exists();

        $adaPenjualanAktif = DB::table('penjualan_asset')
            ->where('id_karyawan', $karyawanId)
            ->where('status', 'Transaksi Belum Selesai')
            ->exists();

        $adaKendalaAktif = DB::table('kendala_barang')
            ->where('id_karyawan', $karyawanId)
            ->whereIn('status', ['Open', 'In progress', 'Closed'])
            ->exists();

        $isActive = $adaPinjamAktif || $adaPenjualanAktif || $adaKendalaAktif;

        DB::table('karyawan')
            ->where('id', $karyawanId)
            ->update(['status' => $isActive ? 'Active' : 'Inactive']);
    }
}