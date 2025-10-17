<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class KaryawanController extends Controller
{
    /**
     * Tampilkan list karyawan.
     *
     * Dukungan:
     * - ?page=n (pagination)
     * - ?per_page=m (jumlah per halaman)
     * - ?q=keyword (cari di nama atau nip)
     */
    public function index(Request $request)
    {
        // default pagination
        $perPage = (int) $request->query('per_page', 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15; // batas max 100

        $q = $request->query('q');

        // query builder
        $query = Karyawan::query();

        if (!empty($q)) {
            $query->where(function ($builder) use ($q) {
                $builder->where('nama', 'ILIKE', "%{$q}%")
                        ->orWhere('nip', 'ILIKE', "%{$q}%");
            });
        }

        // jika user ingin semua tanpa pagination, bisa tambahkan ?all=1
        if ($request->query('all') == '1') {
            $items = $query->orderBy('nama')->get();
            return response()->json([
                'message' => 'Successfully fetched all karyawan.',
                'total' => $items->count(),
                'data' => $items,
            ], Response::HTTP_OK);
        }

        // pagination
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
    // ✅ Validasi manual agar tidak redirect ke HTML
    $validator = Validator::make($request->all(), [
        'nip' => 'required|string|max:20|unique:karyawan,nip',
        'nama' => 'required|string|max:100|unique:karyawan,nama',
    ], [
        'nip.required' => 'NIP wajib diisi.',
        'nip.unique' => 'NIP sudah terdaftar, gunakan NIP lain.',
        'nama.required' => 'Nama wajib diisi.',
        'nama.unique' => 'Nama karyawan sudah terdaftar.',
    ]);

    // ❌ Jika validasi gagal → kembalikan JSON error 422
    if ($validator->fails()) {
        return response()->json([
            'message' => 'Cannot add because the data already exists.',
            'errors' => $validator->errors()
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    try {
        // 🚀 Simpan data baru
        $karyawan = Karyawan::create($validator->validated());

        return response()->json([
            'message' => 'Successfully created a new karyawan.',
            'data' => $karyawan
        ], Response::HTTP_OK);

    } catch (\Exception $e) {
        // ⚠️ Tangani error tak terduga
        return response()->json([
            'message' => 'Failed creating a new karyawan.',
            'error' => $e->getMessage()
        ], Response::HTTP_NOT_ACCEPTABLE);
    }
}

public function update(Request $request, $id)
{
    // ✅ Validasi data (tidak boleh duplikat kecuali dirinya sendiri)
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

        // 🔍 Cek apakah sedang meminjam barang
        $sedangMeminjam = DB::table('peminjaman_pengembalian')
            ->where('id_karyawan', $karyawan->id)
            ->where('status', 'Dipinjam')
            ->exists();

        if ($sedangMeminjam) {
            return response()->json([
                'message' => 'Karyawan ini sedang meminjam barang, tidak dapat mengubah nama atau NIP.'
            ], Response::HTTP_FORBIDDEN);
        }

        // 🚀 Update data jika aman
        $karyawan->update($validator->validated());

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

        // 🔍 Cek apakah karyawan sedang meminjam barang
        $sedangMeminjam = DB::table('peminjaman_pengembalian')
            ->where('id_karyawan', $karyawan->id)
            ->where('status', 'Dipinjam')
            ->exists();

        if ($sedangMeminjam) {
            return response()->json([
                'message' => 'Karyawan ini sedang meminjam barang, tidak dapat dihapus.'
            ], Response::HTTP_FORBIDDEN);
        }

        // 🚀 Hapus data karyawan
        $karyawan->delete();

        return response()->json([
            'message' => 'Successfully deleted karyawan.',
        ], Response::HTTP_OK);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'message' => 'Karyawan not found.',
        ], Response::HTTP_NOT_FOUND);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed to delete karyawan.',
            'error' => $e->getMessage(),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

public function show($id)
{
    try {
        // 🔍 Cari data karyawan
        $karyawan = Karyawan::findOrFail($id);

        // 🔗 Ambil juga daftar peminjaman milik karyawan ini (jika ingin tampilkan)
        $peminjaman = DB::table('peminjaman_pengembalian')
            ->where('id_karyawan', $karyawan->id)
            ->select('id_peminjaman', 'nama_barang', 'tanggal_peminjaman', 'tanggal_pengembalian', 'status')
            ->get();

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