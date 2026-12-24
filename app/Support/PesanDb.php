<?php

namespace App\Support;

use Illuminate\Database\QueryException;

/**
 * Menerjemahkan error database (trigger, CHECK, FK, UNIQUE) jadi pesan yang aman ditampilkan ke pengguna.
 * Pemakaian:
 *   try { ... } catch (QueryException $e) { return back()->withErrors(['umum' => PesanDb::ramah($e)]); }
 */
class PesanDb
{
    public static function ramah(QueryException $e): string
    {
        $pesan = $e->getMessage();

        // Aturan di database (SIGNAL SQLSTATE '45000') sengaja ditulis dalam bahasa pengguna: tampilkan apa adanya.
        // Contoh: "Nominal pembayaran melebihi sisa tagihan pesanan".
        if (preg_match('/1644 (.+?) \(Connection:/s', $pesan, $m)) {
            return trim($m[1]);
        }

        if (str_contains($pesan, 'Stok tidak mencukupi')) {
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

        report($e); // error tak dikenal tetap tercatat di log
        return 'Terjadi kesalahan database. Coba lagi atau hubungi Tech Lead.';
    }
}
