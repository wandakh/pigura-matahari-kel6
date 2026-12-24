<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PembayaranApiController extends Controller
{
    use ApiResponse;

    public function __construct(private PesananService $layanan)
    {
    }

    public function akunPembayaran(): JsonResponse
    {
        $akun = AkunPembayaran::where('aktif', true)
            ->orderBy('metode')
            ->orderBy('id')
            ->get()
            ->map(fn (AkunPembayaran $a) => [
                'id'              => $a->id,
                'metode'          => $a->metode,
                'nama_bank'       => $a->nama_bank,
                'no_rekening'     => $a->no_rekening,
                'atas_nama'       => $a->atas_nama,
                'gambar_qris_url' => $a->gambar_qris ? url(Storage::disk('public')->url($a->gambar_qris)) : null,
            ]);

        return $this->sukses($akun, 'Daftar akun pembayaran aktif berhasil diambil.');
    }

    public function store(Request $request, Pesanan $pesanan): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'pelanggan') {
            return $this->storeDaring($request, $pesanan);
        }

        return $this->storeToko($request, $pesanan);
    }

    public function verifikasi(Request $request, Pembayaran $pembayaran): JsonResponse
    {
        $data = $request->validate([
            'aksi'         => ['required', 'in:terima,tolak'],
            'no_referensi' => ['nullable', 'string', 'max:100'],
            'catatan'      => ['required_if:aksi,tolak', 'nullable', 'string', 'max:500'],
        ]);

        try {
            $hasil = DB::transaction(function () use ($request, $pembayaran, $data): array {
                $terkunci = Pembayaran::with('pesanan')->whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

                if ($terkunci->status !== 'menunggu_verifikasi') {
                    return ['error' => 'Pembayaran ini sudah diproses sebelumnya.'];
                }

                if ($data['aksi'] === 'tolak') {
                    $terkunci->forceFill([
                        'status'            => 'ditolak',
                        'diverifikasi_oleh' => $request->user()->id,
                        'diverifikasi_pada' => now(),
                        'catatan'           => $data['catatan'],
                    ])->save();

                    return ['pembayaran' => $terkunci->fresh()];
                }

                $statusPesanan = $terkunci->pesanan?->status;
                if (! in_array($statusPesanan, PesananService::STATUS_BISA_BAYAR, true)) {
                    return ['error' => 'Pembayaran tidak bisa diverifikasi karena pesanan berstatus ' . ($statusPesanan ?? 'tidak ditemukan') . '.'];
                }

                $noRef = trim((string) ($data['no_referensi'] ?? $terkunci->no_referensi ?? '')) ?: null;
                if ($noRef !== null) {
                    $duplikat = Pembayaran::where('status', 'terverifikasi')
                        ->where('no_referensi', $noRef)
                        ->where('id', '<>', $terkunci->id)
                        ->exists();

                    if ($duplikat) {
                        return ['error' => 'Nomor referensi ini sudah dipakai pembayaran terverifikasi lain.'];
                    }
                }

                $terkunci->forceFill([
                    'status'            => 'terverifikasi',
                    'no_referensi'      => $noRef,
                    'diverifikasi_oleh' => $request->user()->id,
                    'diverifikasi_pada' => now(),
                    'catatan'           => null,
                ])->save();

                return ['pembayaran' => $terkunci->fresh()];
            });
        } catch (QueryException $e) {
            return $this->gagal(PesanDb::ramah($e), 422);
        }

        if (isset($hasil['error'])) {
            return $this->gagal($hasil['error'], 422);
        }

        $pesan = $data['aksi'] === 'terima'
            ? 'Pembayaran diverifikasi dan masuk omzet.'
            : 'Pembayaran ditolak dengan alasan tercatat.';

        return $this->sukses($hasil['pembayaran'], $pesan);
    }

    private function storeToko(Request $request, Pesanan $pesanan): JsonResponse
    {
        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            return $this->gagal('Pesanan berstatus ' . $pesanan->status . ' belum/tidak bisa menerima pembayaran.', 422);
        }

        $data = $request->validate([
            'jenis'              => ['required', 'in:dp,pelunasan'],
            'metode'             => ['required', 'in:tunai,transfer,qris'],
            'nominal'            => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'akun_pembayaran_id' => ['nullable', 'integer', 'exists:akun_pembayaran,id'],
            'no_referensi'       => ['nullable', 'string', 'max:100'],
        ]);

        if ($data['metode'] === 'tunai' && $pesanan->asal === 'daring') {
            throw ValidationException::withMessages([
                'metode' => 'Pembayaran tunai hanya untuk pesanan offline (toko).',
            ]);
        }

        $akunId = $this->validasiAkunPembayaran($data['metode'], $data['akun_pembayaran_id'] ?? null);
        $noRef = $data['metode'] === 'tunai' ? null : (trim((string) ($data['no_referensi'] ?? '')) ?: null);

        try {
            $hasil = DB::transaction(function () use ($request, $pesanan, $data, $akunId, $noRef): array {
                $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

                if (! in_array($terkunci->status, PesananService::STATUS_BISA_BAYAR, true)) {
                    return ['error' => 'Pesanan berstatus ' . $terkunci->status . ' belum/tidak bisa menerima pembayaran.'];
                }

                $this->pastikanReferensiUnik($noRef);

                $tagihan = $this->layanan->tagihan($terkunci->id);
                if (! $tagihan || (float) $tagihan->sisa_tagihan <= 0) {
                    return ['error' => 'Pesanan ini sudah lunas.'];
                }

                $this->layanan->periksaNominal($tagihan, $data['jenis'], (float) $data['nominal'], $terkunci->id);

                $bayar = new Pembayaran();
                $bayar->forceFill([
                    'pesanan_id'         => $terkunci->id,
                    'jenis'              => $data['jenis'],
                    'metode'             => $data['metode'],
                    'nominal'            => $data['nominal'],
                    'tanggal'            => now(),
                    'status'             => 'terverifikasi',
                    'akun_pembayaran_id' => $akunId,
                    'bukti_path'         => null,
                    'no_referensi'       => $noRef,
                    'dibuat_oleh'        => $request->user()->id,
                    'diverifikasi_oleh'  => $request->user()->id,
                    'diverifikasi_pada'  => now(),
                    'catatan'            => null,
                ])->save();

                return ['pembayaran' => $bayar];
            });
        } catch (QueryException $e) {
            return $this->gagal(PesanDb::ramah($e), 422);
        }

        if (isset($hasil['error'])) {
            return $this->gagal($hasil['error'], 422);
        }

        return $this->sukses([
            'pembayaran' => $hasil['pembayaran'],
            'tagihan'    => $this->layanan->tagihan($pesanan->id),
        ], 'Pembayaran dicatat dan terverifikasi.', 201);
    }

    private function storeDaring(Request $request, Pesanan $pesanan): JsonResponse
    {
        $pelanggan = Pelanggan::where('user_id', $request->user()->id)->first();
        if (! $pelanggan || (int) $pesanan->pelanggan_id !== (int) $pelanggan->id) {
            return $this->gagal('Pesanan tidak ditemukan.', 404);
        }

        if ($pesanan->asal !== 'daring') {
            return $this->gagal('Unggah bukti daring hanya berlaku untuk pesanan daring.', 422);
        }

        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            return $this->gagal('Tunggu konfirmasi toko sebelum mengunggah bukti pembayaran.', 422);
        }

        $data = $request->validate([
            'jenis'              => ['required', 'in:dp,pelunasan'],
            'metode'             => ['required', 'in:transfer,qris'],
            'nominal'            => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'akun_pembayaran_id' => ['required', 'integer', 'exists:akun_pembayaran,id'],
            'bukti'              => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'no_referensi'       => ['nullable', 'string', 'max:100'],
        ]);

        $akunId = $this->validasiAkunPembayaran($data['metode'], (int) $data['akun_pembayaran_id']);
        $noRef = trim((string) ($data['no_referensi'] ?? '')) ?: null;
        $buktiPath = null;

        try {
            $hasil = DB::transaction(function () use ($request, $pesanan, $data, $akunId, $noRef, &$buktiPath): array {
                $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

                if (! in_array($terkunci->status, PesananService::STATUS_BISA_BAYAR, true)) {
                    return ['error' => 'Tunggu konfirmasi toko sebelum mengunggah bukti pembayaran.'];
                }

                $this->pastikanReferensiUnik($noRef);

                $tagihan = $this->layanan->tagihan($terkunci->id);
                if (! $tagihan || (float) $tagihan->sisa_tagihan <= 0) {
                    return ['error' => 'Pesanan ini sudah lunas.'];
                }

                $this->layanan->periksaNominal($tagihan, $data['jenis'], (float) $data['nominal'], $terkunci->id);

                $buktiPath = $request->file('bukti')->store('bukti-pembayaran', 'local');

                $bayar = new Pembayaran();
                $bayar->forceFill([
                    'pesanan_id'         => $terkunci->id,
                    'jenis'              => $data['jenis'],
                    'metode'             => $data['metode'],
                    'nominal'            => $data['nominal'],
                    'tanggal'            => now(),
                    'status'             => 'menunggu_verifikasi',
                    'akun_pembayaran_id' => $akunId,
                    'bukti_path'         => $buktiPath,
                    'no_referensi'       => $noRef,
                    'dibuat_oleh'        => $request->user()->id,
                    'diverifikasi_oleh'  => null,
                    'diverifikasi_pada'  => null,
                    'catatan'            => null,
                ])->save();

                return ['pembayaran' => $bayar];
            });
        } catch (QueryException $e) {
            if ($buktiPath !== null) {
                Storage::disk('local')->delete($buktiPath);
            }

            return $this->gagal(PesanDb::ramah($e), 422);
        }

        if (isset($hasil['error'])) {
            return $this->gagal($hasil['error'], 422);
        }

        return $this->sukses($hasil['pembayaran'], 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi karyawan.', 201);
    }

    private function validasiAkunPembayaran(string $metode, ?int $akunId): ?int
    {
        if ($metode === 'tunai') {
            if ($akunId !== null) {
                throw ValidationException::withMessages([
                    'akun_pembayaran_id' => 'Pembayaran tunai tidak memakai rekening atau QRIS tujuan.',
                ]);
            }

            return null;
        }

        if ($akunId === null) {
            throw ValidationException::withMessages([
                'akun_pembayaran_id' => 'Pilih rekening bank atau QRIS tujuan pembayaran.',
            ]);
        }

        $akun = AkunPembayaran::find($akunId);
        if (! $akun || ! $akun->aktif || $akun->metode !== $metode) {
            throw ValidationException::withMessages([
                'akun_pembayaran_id' => 'Akun pembayaran tujuan tidak aktif atau tidak cocok dengan metode yang dipilih.',
            ]);
        }

        return $akun->id;
    }

    private function pastikanReferensiUnik(?string $noRef): void
    {
        if ($noRef === null) {
            return;
        }

        $dipakai = Pembayaran::where('status', 'terverifikasi')
            ->where('no_referensi', $noRef)
            ->exists();

        if ($dipakai) {
            throw ValidationException::withMessages([
                'no_referensi' => 'Nomor referensi ini sudah pernah dipakai pada pembayaran terverifikasi lain.',
            ]);
        }
    }
}
