<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Staf memeriksa bukti pembayaran daring: setujui (masuk ke tagihan) atau tolak (wajib alasan).
// Trigger database menolak persetujuan yang membuat total terverifikasi melebihi total pesanan.
class VerifikasiController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
    }

    // View: pesanan.verifikasi.index — $daftar (paginator pembayaran menunggu_verifikasi: id, jenis, metode, nominal, tanggal, no_nota, nama_pelanggan)
    public function index()
    {
        $daftar = $this->dasar()->where('p.status', 'menunggu_verifikasi')->orderBy('p.id')->paginate(15);

        return view('pesanan.verifikasi.index', compact('daftar'));
    }

    // View: pesanan.verifikasi.show — $pembayaran (+ no_nota, nama_pelanggan, nama_bank, no_rekening, gambar_qris, bukti_path), $tagihan
    public function show(int $pembayaran)
    {
        $baris = $this->dasar()->where('p.id', $pembayaran)->firstOrFail();

        return view('pesanan.verifikasi.show', [
            'pembayaran' => $baris,
            'tagihan'    => $this->layanan->tagihan($baris->pesanan_id),
        ]);
    }

    public function setujui(int $pembayaran)
    {
        $baris = $this->menunggu($pembayaran);

        try {
            DB::table('pembayaran')->where('id', $baris->id)->update([
                'status'            => 'terverifikasi',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
            ]);
        } catch (QueryException $e) {
            return back()->withErrors(['verifikasi' => PesanDb::ramah($e)]);
        }

        return redirect()->route('pesanan.verifikasi.index')->with('sukses', 'Pembayaran diverifikasi.');
    }

    public function tolak(Request $request, int $pembayaran)
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:255']]);
        $baris = $this->menunggu($pembayaran);

        DB::table('pembayaran')->where('id', $baris->id)->update([
            'status'            => 'ditolak',
            'catatan'           => $data['catatan'],
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        return redirect()->route('pesanan.verifikasi.index')->with('sukses', 'Pembayaran ditolak.');
    }

    private function menunggu(int $id): object
    {
        $baris = DB::table('pembayaran')->where('id', $id)->first();
        abort_unless($baris, 404);

        if ($baris->status !== 'menunggu_verifikasi') {
            abort(422, 'Pembayaran ini sudah diproses (' . $baris->status . ').');
        }

        return $baris;
    }

    private function dasar()
    {
        return DB::table('pembayaran as p')
            ->join('pesanan as s', 's.id', '=', 'p.pesanan_id')
            ->join('pelanggan as l', 'l.id', '=', 's.pelanggan_id')
            ->leftJoin('akun_pembayaran as a', 'a.id', '=', 'p.akun_pembayaran_id')
            ->select('p.*', 's.no_nota', 'l.nama as nama_pelanggan', 'a.nama_bank', 'a.no_rekening', 'a.gambar_qris');
    }
}
