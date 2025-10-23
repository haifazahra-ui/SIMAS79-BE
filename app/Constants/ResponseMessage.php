<?php

namespace App\Constants;

class ResponseMessage
{
    // ===== Inventaris =====
    const LIST_SUCCESS        = 'Daftar inventaris berhasil diambil.';
    const CREATE_SUCCESS      = 'Inventaris berhasil ditambahkan.';
    const CREATE_FAILED       = 'Gagal menambahkan inventaris.';
    const FETCH_SUCCESS       = 'Detail inventaris berhasil diambil.';
    const UPDATE_SUCCESS      = 'Inventaris berhasil diperbarui.';
    const UPDATE_FAILED       = 'Gagal memperbarui inventaris.';
    const DELETE_SUCCESS      = 'Inventaris berhasil dihapus.';
    const NOT_FOUND           = 'Inventaris tidak ditemukan.';
    const SEARCH_RESULT       = 'Hasil pencarian inventaris.';

    // ===== Validasi status =====
    const CANNOT_UPDATE_SOLD      = 'Barang sudah terjual dan tidak dapat diubah statusnya.';
    const CANNOT_UPDATE_BORROWED  = 'Barang sedang Dipinjam, hanya bisa ubah ke status Tersedia atau Terjual.';
    const CANNOT_UPDATE_UNAVAILABLE = 'Barang tidak tersedia, hanya bisa diubah ke Tersedia setelah diperbaiki.';
    const CANNOT_UPDATE_OTHER     = 'Barang dengan status :status tidak dapat diubah selain statusnya.';
    const CANNOT_DELETE_STATUS    = 'Barang dengan status :status tidak dapat dihapus.';
    
    // ===== Karyawan =====
    const KARYAWAN_LIST_SUCCESS         = 'Successfully fetched karyawan.';
    const KARYAWAN_LIST_ALL_SUCCESS     = 'Successfully fetched all karyawan.';
    const KARYAWAN_CREATE_SUCCESS       = 'Successfully created a new karyawan.';
    const KARYAWAN_CREATE_FAILED        = 'Failed creating a new karyawan.';
    const KARYAWAN_ALREADY_EXISTS       = 'Cannot add because the data already exists.';
    const KARYAWAN_UPDATE_SUCCESS       = 'Successfully updated karyawan.';
    const KARYAWAN_UPDATE_FAILED        = 'Failed to update karyawan.';
    const KARYAWAN_DELETE_SUCCESS       = 'Successfully deleted karyawan.';
    const KARYAWAN_DELETE_FAILED        = 'Failed to delete karyawan.';
    const KARYAWAN_NOT_FOUND            = 'Karyawan not found.';
    const KARYAWAN_VALIDATION_FAILED    = 'Validation failed.';
    const KARYAWAN_DETAIL_SUCCESS       = 'Successfully fetched karyawan detail.';
    const KARYAWAN_DETAIL_FAILED        = 'Failed to fetch karyawan detail.';
    const KARYAWAN_STILL_BORROWING      = 'Karyawan ini sedang meminjam barang, tidak dapat dihapus.';
    const KARYAWAN_STILL_BORROWING_UPDATE = 'Karyawan ini sedang meminjam barang, tidak dapat mengubah nama atau NIP.';

    // ===== Kendala Barang =====
    const KENDALA_LIST_SUCCESS              = 'Successfully fetched kendala barang.';
    const KENDALA_CREATE_SUCCESS            = 'Successfully created a new kendala barang.';
    const KENDALA_CREATE_FAILED             = 'Failed creating kendala barang.';
    const KENDALA_DETAIL_SUCCESS            = 'Successfully fetched kendala barang detail.';
    const KENDALA_DETAIL_FAILED             = 'Failed fetching kendala barang detail.';
    const KENDALA_UPDATE_SUCCESS            = 'Successfully updated kendala barang.';
    const KENDALA_UPDATE_FAILED             = 'Failed updating kendala barang.';
    const KENDALA_DELETE_SUCCESS            = 'Successfully deleted kendala barang.';
    const KENDALA_DELETE_FAILED             = 'Failed deleting kendala barang.';
    const KENDALA_NOT_FOUND                 = 'Data kendala barang tidak ditemukan.';
    const KENDALA_VALIDATION_FAILED         = 'Validasi gagal saat mengolah kendala barang.';
    const KENDALA_DELETE_FORBIDDEN          = 'Data kendala hari ini tidak boleh dihapus.';

    // ===== Penjualan aset =====
    const PENJUALAN_LIST_SUCCESS           = 'Data penjualan asset berhasil diambil.';
    const PENJUALAN_DETAIL_SUCCESS         = 'Data penjualan asset berhasil ditampilkan.';
    const PENJUALAN_CREATE_SUCCESS         = 'Data penjualan asset berhasil ditambahkan.';
    const PENJUALAN_CREATE_FAILED          = 'Gagal menambahkan data penjualan asset.';
    const PENJUALAN_UPDATE_SUCCESS         = 'Data penjualan asset berhasil diubah.';
    const PENJUALAN_UPDATE_FAILED          = 'Gagal mengubah data penjualan asset.';
    const PENJUALAN_DELETE_SUCCESS         = 'Data penjualan asset berhasil dihapus.';
    const PENJUALAN_DELETE_FAILED          = 'Gagal menghapus data penjualan asset.';
    const PENJUALAN_NOT_FOUND              = 'Data penjualan asset tidak ditemukan.';
    const PENJUALAN_VALIDATION_FAILED      = 'Validasi gagal saat mengolah data penjualan asset.';

    // ==== Pinjam kembali =====
      const PINJAM_LIST_SUCCESS           = 'Successfully fetched peminjaman data.';
    const PINJAM_DETAIL_SUCCESS         = 'Successfully fetched peminjaman detail.';
    const PINJAM_DETAIL_FAILED          = 'Failed fetching peminjaman detail.';
    const PINJAM_CREATE_SUCCESS         = 'Successfully created a new peminjaman.';
    const PINJAM_CREATE_FAILED          = 'Failed creating a new peminjaman.';
    const PINJAM_UPDATE_SUCCESS         = 'Successfully updated peminjaman.';
    const PINJAM_UPDATE_FAILED          = 'Failed updating peminjaman.';
    const PINJAM_DELETE_SUCCESS         = 'Successfully deleted peminjaman.';
    const PINJAM_DELETE_FAILED          = 'Failed deleting peminjaman.';
    const PINJAM_VALIDATION_FAILED      = 'Validasi gagal.';
    const PINJAM_NOT_FOUND              = 'Peminjaman tidak ditemukan.';
    const PINJAM_ITEM_STILL_BORROWED    = 'Cannot delete data while item is still borrowed (status: Dipinjam).';

    // ==== Stock kebutuhan ====
     const STOK_GET_SUCCESS = 'Data stok kebutuhan berhasil diambil';
    const STOK_CREATE_SUCCESS = 'Data stok kebutuhan berhasil ditambahkan';
    const STOK_CREATE_FAIL = 'Gagal menambahkan data stok kebutuhan';
    const STOK_CREATE_ERROR = 'Terjadi kesalahan saat menyimpan data stok kebutuhan';
    const STOK_UPDATE_SUCCESS = 'Data stok kebutuhan berhasil diubah';
    const STOK_UPDATE_FAIL = 'Gagal mengubah data stok kebutuhan';
    const STOK_UPDATE_ERROR = 'Terjadi kesalahan saat mengubah data stok kebutuhan';
    const STOK_SHOW_SUCCESS = 'Data stok kebutuhan berhasil ditampilkan';
    const STOK_SHOW_ERROR = 'Terjadi kesalahan saat menampilkan data stok kebutuhan';
    const STOK_DELETE_SUCCESS = 'Data stok kebutuhan berhasil dihapus';
    const STOK_DELETE_ERROR = 'Terjadi kesalahan saat menghapus data stok kebutuhan';
}
