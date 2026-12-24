<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pesanan\PesananRequest;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananApiController extends Controller
{
    use ApiResponse;

    public function __construct(private PesananService $layanan)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,menunggu_konfirmasi,diterima,menunggu_bahan,dikerjakan,selesai,diambil_diantar,dibatalkan'],
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $q = $filter['q'] ?? null;
        $statusDipilih = $filter['status'] ?? null;

        $query = Pesanan::with(['pelanggan:id,nama,jenis,no_hp', 'detail.modelPigura:id,nama', 'detail.warna:id,nama_warna', 'detail.piguraStandar:id,ukuran']);

        if ($user->role === 'pelanggan') {
            $pelanggan = Pelanggan::where('user_id', $user->id)->first();
            if (! $pelanggan) {
                return $this->sukses([], 'Belum ada data pesanan.');
            }
            $query->where('pelanggan_id', $pelanggan->id);
        }

        $pesanan = $query
            ->when($q, fn ($x) => $x->where(
                fn ($w) => $w->where('no_nota', 'like', "%{$q}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$q}%"))
            ))
            ->when($statusDipilih && $statusDipilih !== 'semua', fn ($x) => $x->where('status', $statusDipilih))
            ->when($filter['dari'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '>=', $d))
            ->when($filter['sampai'] ?? null, fn ($x, $d) => $x->whereDate('tanggal_pesan', '<=', $d))
            ->orderByDesc('id')
            ->paginate(15);

        $ids = $pesanan->getCollection()->pluck('id');
        $tagihanMap = $ids->isEmpty()
            ? collect()
            : DB::table('v_pesanan_tagihan')->whereIn('pesanan_id', $ids)->get()->keyBy('pesanan_id');

        $pesanan->getCollection()->transform(function (Pesanan $p) use ($tagihanMap) {
            $t = $tagihanMap->get($p->id);
            $p->setAttribute('tagihan', $t ? [
                'total_harga'   => (float) $t->total_harga,
                'total_dibayar' => (float) $t->total_dibayar,
                'sisa_tagihan'  => (float) $t->sisa_tagihan,
            ] : null);

            return $p;
        });

        return $this->sukses($pesanan, 'Daftar pesanan berhasil diambil.');
    }

    public function show(Request $request, Pesanan $pesanan): JsonResponse
    {
        $user = $request->user();
        if ($user->role === 'pelanggan') {
            $pelanggan = Pelanggan::where('user_id', $user->id)->first();
            if (! $pelanggan || (int) $pesanan->pelanggan_id !== (int) $pelanggan->id) {
                return $this->gagal('Pesanan tidak ditemukan.', 404);
            }
        }

        $pesanan->load([
            'pelanggan',
            'promosi',
            'detail.modelPigura:id,nama,harga',
            'detail.warna:id,nama_warna',
            'detail.piguraStandar:id,ukuran,harga',
            'pembayaran.akunPembayaran',
        ]);

        $tagihan = $this->layanan->tagihan($pesanan->id);

        return $this->sukses([
            'pesanan'    => $pesanan,
            'tagihan'    => $tagihan ? [
                'total_harga'   => (float) $tagihan->total_harga,
                'total_dibayar' => (float) $tagihan->total_dibayar,
                'sisa_tagihan'  => (float) $tagihan->sisa_tagihan,
                'minimal_dp'    => $this->layanan->minimalDp((float) $tagihan->total_harga),
            ] : null,
            'transisi_tersedia' => $user->role === 'pelanggan' ? [] : $this->layanan->transisiTersedia($pesanan),
        ], 'Detail pesanan berhasil diambil.');
    }

    public function store(PesananRequest $request): JsonResponse
    {
        $user = $request->user();
        $header = $request->headerData();

        if ($user->role === 'pelanggan') {
            $pelanggan = Pelanggan::where('user_id', $user->id)->first();
            if (! $pelanggan) {
                return $this->gagal('Profil pelanggan belum terdaftar untuk akun ini.', 422);
            }

            $header['pelanggan_id'] = $pelanggan->id;
            if (empty($header['kontak_dihubungi']) && ! empty($pelanggan->no_hp)) {
                $header['kontak_dihubungi'] = $pelanggan->no_hp;
            }

            try {
                $pesanan = $this->layanan->simpan($header, $request->validated()['items'], 'daring');
            } catch (QueryException $e) {
                return $this->gagal(PesanDb::ramah($e), 422);
            }

            $pesanan->load(['pelanggan', 'detail.modelPigura:id,nama', 'detail.warna:id,nama_warna', 'detail.piguraStandar:id,ukuran']);

            return $this->sukses([
                'pesanan' => $pesanan,
                'tagihan' => $this->layanan->tagihan($pesanan->id),
            ], 'Pesanan daring berhasil diajukan. Menunggu konfirmasi toko.', 201);
        }

        if ($request->input('mode_pelanggan') === 'baru') {
            $pelangganBaru = new Pelanggan();
            $pelangganBaru->forceFill([
                'user_id' => null,
                'nama'    => trim((string) $request->validated()['pelanggan_baru_nama']),
                'no_hp'   => $request->validated()['pelanggan_baru_no_hp'] ?? null,
                'jenis'   => $request->validated()['pelanggan_baru_jenis'] ?? 'individu',
            ])->save();

            $header['pelanggan_id'] = $pelangganBaru->id;
            if (empty($header['kontak_dihubungi']) && ! empty($pelangganBaru->no_hp)) {
                $header['kontak_dihubungi'] = $pelangganBaru->no_hp;
            }
        }

        try {
            $pesanan = $this->layanan->simpan($header, $request->validated()['items'], 'toko');
            $status = $this->layanan->terima($pesanan->id, $user->id);
        } catch (QueryException $e) {
            return $this->gagal(PesanDb::ramah($e), 422);
        }

        $pesanan->refresh()->load(['pelanggan', 'detail.modelPigura:id,nama', 'detail.warna:id,nama_warna', 'detail.piguraStandar:id,ukuran']);

        $pesan = $status === 'menunggu_bahan'
            ? 'Pesanan toko dicatat dengan status menunggu_bahan karena stok pigura standar tidak cukup.'
            : 'Pesanan toko berhasil dicatat dan diterima.';

        return $this->sukses([
            'pesanan' => $pesanan,
            'tagihan' => $this->layanan->tagihan($pesanan->id),
        ], $pesan, 201);
    }

    public function konfirmasi(Request $request, Pesanan $pesanan): JsonResponse
    {
        $data = $request->validate([
            'target_selesai'   => ['nullable', 'date', 'after_or_equal:' . $pesanan->tanggal_pesan],
            'kontak_dihubungi' => ['nullable', 'string', 'max:20'],
        ]);

        $bisa = $pesanan->status === 'menunggu_konfirmasi'
            || ($pesanan->status === 'menunggu_bahan' && $pesanan->jenis === 'standar');

        if (! $bisa) {
            return $this->gagal('Pesanan tidak dapat dikonfirmasi dari status ' . $pesanan->status . '.', 422);
        }

        try {
            $pesanan->forceFill([
                'target_selesai'   => $data['target_selesai'] ?? $pesanan->target_selesai,
                'kontak_dihubungi' => $data['kontak_dihubungi'] ?? $pesanan->kontak_dihubungi,
            ])->save();

            $status = $this->layanan->terima($pesanan->id, $request->user()->id);
        } catch (QueryException $e) {
            return $this->gagal(PesanDb::ramah($e), 422);
        }

        $pesanan->refresh();

        return $this->sukses([
            'pesanan' => $pesanan,
            'status'  => $status,
        ], 'Pesanan ' . $pesanan->no_nota . ' berhasil diproses dengan status ' . $status . '.');
    }

    public function ubahStatus(Request $request, Pesanan $pesanan): JsonResponse
    {
        $diizinkan = $this->layanan->transisiTersedia($pesanan);
        $data = $request->validate(['status' => ['required', 'string']]);

        if (! in_array($data['status'], $diizinkan, true)) {
            return $this->gagal(
                'Perpindahan status ' . $pesanan->status . ' ke ' . $data['status'] . ' tidak diizinkan.',
                422,
                ['transisi_tersedia' => $diizinkan]
            );
        }

        $pesanan->forceFill(['status' => $data['status']])->save();

        return $this->sukses($pesanan->fresh(), 'Status pesanan berhasil diperbarui.');
    }

    public function batalkan(Request $request, Pesanan $pesanan): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'pelanggan') {
            $pelanggan = Pelanggan::where('user_id', $user->id)->first();
            if (! $pelanggan || (int) $pesanan->pelanggan_id !== (int) $pelanggan->id) {
                return $this->gagal('Pesanan tidak ditemukan.', 404);
            }

            if ($pesanan->status !== 'menunggu_konfirmasi') {
                return $this->gagal('Pesanan yang sudah diproses tidak dapat dibatalkan sendiri.', 422);
            }

            $pesanan->forceFill(['status' => 'dibatalkan'])->save();

            return $this->sukses($pesanan->fresh(), 'Pesanan berhasil dibatalkan.');
        }

        if (! in_array($pesanan->status, PesananService::STATUS_BISA_DIBATALKAN, true)) {
            return $this->gagal('Pesanan berstatus ' . $pesanan->status . ' tidak bisa dibatalkan.', 422);
        }

        try {
            $this->layanan->batalkan($pesanan->id);
        } catch (QueryException $e) {
            return $this->gagal(PesanDb::ramah($e), 422);
        }

        return $this->sukses($pesanan->fresh(), 'Pesanan berhasil dibatalkan.');
    }
}
