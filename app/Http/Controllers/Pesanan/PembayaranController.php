<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\AkunPembayaran;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Pencatatan pembayaran: (1) staf untuk transaksi toko/langsung, (2) pelanggan unggah bukti daring.
class PembayaranController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // Staf (pemilik/karyawan): tunai, transfer, atau QRIS -> langsung terverifikasi (ERD Bagian 2).
    public function storeToko(Request $request, Pesanan $pesanan)
    {
        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            return back()->withErrors(['pembayaran' => 'Pesanan berstatus ' . $pesanan->status . ' belum/tidak bisa menerima pembayaran.']);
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
        $this->pastikanReferensiUnik($noRef);

        $tagihan = $this->layanan->tagihan($pesanan->id);

        if (! $tagihan || (float) $tagihan->sisa_tagihan <= 0) {
            return back()->withErrors(['pembayaran' => 'Pesanan ini sudah lunas.']);
        }

        $this->layanan->periksaNominal($tagihan, $data['jenis'], (float) $data['nominal'], $pesanan->id);

        try {
            $bayar = new Pembayaran();
            $bayar->forceFill([
                'pesanan_id'         => $pesanan->id,
                'jenis'              => $data['jenis'],
                'metode'             => $data['metode'],
                'nominal'            => $data['nominal'],
                'tanggal'            => now(),
                'status'             => 'terverifikasi',
                'akun_pembayaran_id' => $akunId,
                'bukti_path'         => null,
                'no_referensi'       => $noRef,
                'dibuat_oleh'        => auth()->id(),
                'diverifikasi_oleh'  => auth()->id(),
                'diverifikasi_pada'  => now(),
                'catatan'            => null,
            ])->save();
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['pembayaran' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.pesanan.show', $pesanan)->with('sukses', 'Pembayaran dicatat dan terverifikasi.');
    }

    // Pelanggan: unggah bukti transfer / QRIS untuk pesanan daring milik sendiri -> menunggu_verifikasi.
    public function storeDaring(Request $request, Pesanan $pesanan)
    {
        $pelanggan = Pelanggan::where('user_id', auth()->id())->firstOrFail();
        abort_unless((int) $pesanan->pelanggan_id === (int) $pelanggan->id, 404);

        if ($pesanan->asal !== 'daring') {
            return back()->withErrors(['pembayaran' => 'Unggah bukti daring hanya berlaku untuk pesanan daring.']);
        }

        if (! in_array($pesanan->status, PesananService::STATUS_BISA_BAYAR, true)) {
            return back()->withErrors(['pembayaran' => 'Tunggu konfirmasi toko sebelum mengunggah bukti pembayaran.']);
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
        $this->pastikanReferensiUnik($noRef);

        $tagihan = $this->layanan->tagihan($pesanan->id);

        if (! $tagihan || (float) $tagihan->sisa_tagihan <= 0) {
            return back()->withErrors(['pembayaran' => 'Pesanan ini sudah lunas.']);
        }

        $this->layanan->periksaNominal($tagihan, $data['jenis'], (float) $data['nominal'], $pesanan->id);

        $buktiPath = $request->file('bukti')->store('bukti-pembayaran', 'public');

        try {
            $bayar = new Pembayaran();
            $bayar->forceFill([
                'pesanan_id'         => $pesanan->id,
                'jenis'              => $data['jenis'],
                'metode'             => $data['metode'],
                'nominal'            => $data['nominal'],
                'tanggal'            => now(),
                'status'             => 'menunggu_verifikasi',
                'akun_pembayaran_id' => $akunId,
                'bukti_path'         => $buktiPath,
                'no_referensi'       => $noRef,
                'dibuat_oleh'        => auth()->id(),
                'diverifikasi_oleh'  => null,
                'diverifikasi_pada'  => null,
                'catatan'            => null,
            ])->save();
        } catch (QueryException $e) {
            Storage::disk('public')->delete($buktiPath);
            return back()->withInput()->withErrors(['pembayaran' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.saya.show', $pesanan)->with('sukses', 'Bukti pembayaran diunggah. Menunggu verifikasi karyawan.');
    }

    /** Memastikan aturan ck_bayar_tunai & kecocokan metode akun pembayaran aktif. */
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

    /** Mencegah klaim ganda: nomor referensi mutasi/RRN yang sudah terverifikasi tidak boleh dipakai ulang. */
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
