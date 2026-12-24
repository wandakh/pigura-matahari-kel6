<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\Distributor;
use App\Models\PiguraStandar;
use App\Models\PurchaseOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestokService
{
    public const KONTAK_DEFAULT_SUMBER_KARYA = '+62 812-8340-484';

    public const STATUS_PO_BERJALAN = ['draft', 'terkirim', 'dikonfirmasi', 'dikirim'];

    // Target aman 2x batas minimum agar stok tidak langsung menipis kembali setelah restok.
    public static function hitungRekomendasi(int $stok, int $batasMinimum): int
    {
        return max(1, ($batasMinimum * 2) - $stok);
    }

    public static function formatNomorWa(?string $kontak): ?string
    {
        if (! $kontak) {
            return null;
        }

        $angka = preg_replace('/[^0-9]/', '', $kontak);
        if (! is_string($angka) || strlen($angka) < 9) {
            return null;
        }

        if (str_starts_with($angka, '0')) {
            return '62' . substr($angka, 1);
        }

        return $angka;
    }

    /**
     * Daftar stok menipis dari v_stok_menipis lengkap dengan satuan dan rekomendasi jumlah pesan.
     *
     * @return Collection<int, object>
     */
    public function daftarRekomendasi(): Collection
    {
        $daftar = DB::table('v_stok_menipis')
            ->orderBy('jenis')
            ->orderBy('barang')
            ->get();

        $bahanIds = $daftar
            ->where('jenis', 'bahan_baku')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values();

        $satuanMap = $bahanIds->isEmpty()
            ? collect()
            : BahanBaku::whereIn('id', $bahanIds)->pluck('satuan', 'id');

        $poAktifPerItem = $this->petaPoAktifPerItem();

        return $daftar->map(function (object $item) use ($satuanMap, $poAktifPerItem): object {
            $stok = (int) $item->stok;
            $batas = (int) $item->batas_minimum;
            $isStandar = $item->jenis === 'pigura_standar';
            $kunci = "{$item->jenis}:{$item->id}";
            $poAktif = $poAktifPerItem[$kunci] ?? [];

            $item->label = $isStandar ? 'Pigura Standar ' . $item->barang : $item->barang;
            $item->satuan = $isStandar ? 'pcs' : (string) ($satuanMap->get((int) $item->id) ?? 'unit');
            $item->rekomendasi = self::hitungRekomendasi($stok, $batas);
            $item->po_aktif = $poAktif;
            $item->dalam_pesanan = array_sum(array_column($poAktif, 'sisa'));
            $item->sedang_dipesan = $item->dalam_pesanan > 0;

            return $item;
        });
    }

    /** @return Collection<int, PurchaseOrder> */
    public function poBerjalan(): Collection
    {
        return PurchaseOrder::with('distributor')
            ->whereIn('status', self::STATUS_PO_BERJALAN)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Memetakan item yang masih memiliki sisa pesanan belum diterima pada PO berjalan.
     *
     * @return array<string, array<int, array{po_id: int, no_po: string, status: string, status_label: string, sisa: int}>>
     */
    public function petaPoAktifPerItem(): array
    {
        $rows = DB::table('detail_po as d')
            ->join('purchase_order as po', 'po.id', '=', 'd.po_id')
            ->leftJoin(
                DB::raw('(SELECT detail_po_id, SUM(jumlah_diterima) AS sudah FROM detail_penerimaan GROUP BY detail_po_id) as p'),
                'p.detail_po_id',
                '=',
                'd.id'
            )
            ->whereIn('po.status', self::STATUS_PO_BERJALAN)
            ->select([
                'po.id as po_id',
                'po.no_po',
                'po.status',
                'd.bahan_baku_id',
                'd.pigura_standar_id',
                'd.jumlah',
                DB::raw('COALESCE(p.sudah, 0) as sudah_diterima'),
            ])
            ->orderByDesc('po.id')
            ->get();

        $peta = [];
        foreach ($rows as $r) {
            $sisa = (int) $r->jumlah - (int) $r->sudah_diterima;
            if ($sisa <= 0) {
                continue;
            }

            $kunci = $r->bahan_baku_id !== null
                ? 'bahan_baku:' . (int) $r->bahan_baku_id
                : 'pigura_standar:' . (int) $r->pigura_standar_id;

            $peta[$kunci][] = [
                'po_id'        => (int) $r->po_id,
                'no_po'        => (string) $r->no_po,
                'status'       => (string) $r->status,
                'status_label' => PurchaseOrder::labelStatus((string) $r->status),
                'sisa'         => $sisa,
            ];
        }

        return $peta;
    }

    /**
     * Membuat Draft PO otomatis beserta seluruh detail itemnya dalam satu transaksi.
     *
     * @param  array<int, array{jenis: string, id: int, jumlah: int}>  $items
     */
    public function buatPoOtomatis(Distributor $distributor, array $items, int $pemilikId): PurchaseOrder
    {
        for ($coba = 1; ; $coba++) {
            try {
                $po = DB::transaction(function () use ($distributor, $items, $pemilikId): PurchaseOrder {
                    $po = new PurchaseOrder();
                    $po->forceFill([
                        'no_po'          => $this->buatNoPo(),
                        'distributor_id' => $distributor->id,
                        'dibuat_oleh'    => $pemilikId,
                        'tanggal'        => today()->toDateString(),
                        'status'         => 'draft',
                    ])->save();

                    foreach ($items as $it) {
                        $isBahan = $it['jenis'] === 'bahan_baku';

                        DB::table('detail_po')->insert([
                            'po_id'             => $po->id,
                            'bahan_baku_id'     => $isBahan ? (int) $it['id'] : null,
                            'pigura_standar_id' => $isBahan ? null : (int) $it['id'],
                            'jumlah'            => (int) $it['jumlah'],
                            'harga_kesepakatan' => null,
                        ]);
                    }

                    return $po;
                });

                return $po->load(['distributor', 'detail.bahanBaku', 'detail.piguraStandar']);
            } catch (UniqueConstraintViolationException $e) {
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Menyusun teks pesan WhatsApp siap kirim dari rincian item Purchase Order.
     *
     * @param  array<int, array{label: string, jumlah: int, satuan: string}>  $rincian
     */
    public function buatPesanWa(Distributor $distributor, array $rincian, ?string $noPo = null): string
    {
        $barisItem = collect($rincian)
            ->map(fn (array $it): string => "- {$it['label']}: {$it['jumlah']} {$it['satuan']}")
            ->implode("\n");

        $judulPo = $noPo ? " ({$noPo})" : '';

        return "Halo {$distributor->nama}, kami dari Pigura Matahari Purwokerto ingin memesan restok barang{$judulPo}:\n"
            . "{$barisItem}\n\n"
            . 'Mohon konfirmasi ketersediaan, harga kesepakatan, dan jadwal pengirimannya. Terima kasih.';
    }

    public function buatUrlWaDariPo(PurchaseOrder $po): ?string
    {
        $po->loadMissing(['distributor', 'detail.bahanBaku', 'detail.piguraStandar']);
        $distributor = $po->distributor;
        $nomor = self::formatNomorWa($distributor?->kontak);

        if (! $distributor || $nomor === null) {
            return null;
        }

        $rincian = $po->detail->map(function ($d): array {
            if ($d->bahanBaku) {
                return [
                    'label'  => $d->bahanBaku->nama,
                    'jumlah' => (int) $d->jumlah,
                    'satuan' => $d->bahanBaku->satuan,
                ];
            }

            return [
                'label'  => 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-'),
                'jumlah' => (int) $d->jumlah,
                'satuan' => 'pcs',
            ];
        })->all();

        $pesan = $this->buatPesanWa($distributor, $rincian, $po->no_po);

        return "https://wa.me/{$nomor}?text=" . rawurlencode($pesan);
    }

    /**
     * Memetakan daftar item input menjadi ringkasan label & satuan untuk validasi atau preview.
     *
     * @param  array<int, array{jenis: string, id: int, jumlah: int}>  $items
     * @return array<int, array{label: string, jumlah: int, satuan: string}>
     */
    public function ringkasanItem(array $items): array
    {
        $bahanIds = collect($items)->where('jenis', 'bahan_baku')->pluck('id')->map(fn ($id) => (int) $id)->unique();
        $standarIds = collect($items)->where('jenis', 'pigura_standar')->pluck('id')->map(fn ($id) => (int) $id)->unique();

        $bahanMap = $bahanIds->isEmpty() ? collect() : BahanBaku::whereIn('id', $bahanIds)->get()->keyBy('id');
        $standarMap = $standarIds->isEmpty() ? collect() : PiguraStandar::whereIn('id', $standarIds)->get()->keyBy('id');

        return collect($items)->map(function (array $it) use ($bahanMap, $standarMap): array {
            if ($it['jenis'] === 'bahan_baku') {
                $b = $bahanMap->get((int) $it['id']);

                return [
                    'label'  => $b?->nama ?? 'Bahan Baku',
                    'jumlah' => (int) $it['jumlah'],
                    'satuan' => $b?->satuan ?? 'unit',
                ];
            }

            $s = $standarMap->get((int) $it['id']);

            return [
                'label'  => 'Pigura Standar ' . ($s?->ukuran ?? '-'),
                'jumlah' => (int) $it['jumlah'],
                'satuan' => 'pcs',
            ];
        })->all();
    }

    private function buatNoPo(): string
    {
        $awalan = 'PO-' . now()->format('Ymd') . '-';
        $terakhir = DB::table('purchase_order')->where('no_po', 'like', $awalan . '%')->max('no_po');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
