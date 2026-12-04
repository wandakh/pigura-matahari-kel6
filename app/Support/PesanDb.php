<?php

namespace App\Support;

use Illuminate\Database\QueryException;

class PesanDb
{
    public static function ramah(QueryException $e): string
    {
        $pesan = $e->getMessage();

        $aturanProsedur = [
            'Pembayaran tunai hanya untuk pesanan offline (toko)',
            'Nominal pembayaran melebihi sisa tagihan pesanan',
            'Pesanan standar wajib memilih ukuran pigura standar',
            'Pesanan custom tidak boleh memakai ukuran pigura standar',
            'Item yang diterima bukan bagian dari PO penerimaan ini',
            'Jumlah diterima melebihi jumlah yang dipesan di PO',
            'Penerimaan barang tidak boleh diubah; catat koreksi stok secara terpisah',
            'Penerimaan barang tidak boleh dihapus; catat koreksi stok secara terpisah',
            'Pesanan tidak ada atau statusnya tidak bisa diterima',
            'Pesanan tidak ada atau sudah dikerjakan sehingga tidak bisa dibatalkan',
        ];

        foreach ($aturanProsedur as $aturan) {
            if (str_contains($pesan, $aturan)) {
                return $aturan . '.';
            }
        }

        if (str_contains($pesan, 'Stok tidak mencukupi') || str_contains($pesan, 'ck_pstd_stok') || str_contains($pesan, 'ck_bahan_stok')) {
            return 'Stok tidak mencukupi.';
        }
        if (str_contains($pesan, 'Duplicate entry')) {
            return 'Data kembar: nilai ini sudah dipakai.';
        }
        if (str_contains($pesan, 'Cannot delete or update a parent row')) {
            return 'Data ini sudah dipakai data lain, jadi tidak bisa dihapus.';
        }
        if (str_contains($pesan, 'foreign key constraint')) {
            return 'Data yang dipilih tidak valid (relasi tidak cocok).';
        }
        if (str_contains($pesan, 'Check constraint') || str_contains($pesan, 'ck_')) {
            return 'Data melanggar aturan database, periksa kembali isiannya.';
        }

        report($e);
        return 'Terjadi kesalahan database. Coba lagi atau hubungi Tech Lead.';
    }
}