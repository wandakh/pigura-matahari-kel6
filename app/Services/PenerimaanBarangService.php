<?php

namespace App\Services;

use App\Models\DetailPenerimaan;
use App\Models\DetailPo;
use App\Models\PenerimaanBarang;
use App\Models\Pengeluaran;
use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenerimaanBarangService
{
    /**
     * Mencatat penerimaan barang PO (stok naik lewat trigger DB), memperbarui status PO bila tuntas,
     * dan otomatis mencatat pengeluaran kategori bahan bila item memiliki harga kesepakatan.
     *
     * @param  array<int, array{detail_po_id: int|string, jumlah_diterima: int|string}>  $items
     * @return array{penerimaan: PenerimaanBarang, pengeluaran: ?Pengeluaran}
     */
    public function catat(int $poId, string $tanggalTerima, array $items, int $penerimaId): array
    {
        $barisTerima = collect($items)
            ->filter(fn (array $it): bool => (int) $it['jumlah_diterima'] > 0)
            ->values();

        if ($barisTerima->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu item harus memiliki jumlah diterima lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($poId, $tanggalTerima, $barisTerima, $penerimaId): array {
            $po = PurchaseOrder::with(['distributor', 'detail.bahanBaku', 'detail.piguraStandar'])
                ->lockForUpdate()
                ->findOrFail($poId);

            if (! in_array($po->status, ['dikonfirmasi', 'dikirim'], true)) {
                throw ValidationException::withMessages([
                    'po_id' => 'Hanya PO berstatus dikonfirmasi atau dikirim yang bisa dicatat penerimaannya.',
                ]);
            }

            $detailMap = $po->detail->keyBy('id');
            foreach ($barisTerima as $it) {
                if (! $detailMap->has((int) $it['detail_po_id'])) {
                    throw ValidationException::withMessages([
                        'items' => 'Item yang diterima bukan bagian dari PO penerimaan ini.',
                    ]);
                }
            }

            $penerimaan = new PenerimaanBarang();
            $penerimaan->forceFill([
                'po_id'          => $po->id,
                'diterima_oleh'  => $penerimaId,
                'tanggal_terima' => $tanggalTerima,
            ])->save();

            foreach ($barisTerima as $it) {
                $detail = new DetailPenerimaan();
                $detail->forceFill([
                    'penerimaan_id'   => $penerimaan->id,
                    'detail_po_id'    => (int) $it['detail_po_id'],
                    'jumlah_diterima' => (int) $it['jumlah_diterima'],
                ])->save();
            }

            // Cek kelengkapan seluruh item PO dalam satu query agregasi.
            $semuaDetail = DetailPo::where('po_id', $po->id)
                ->withSum('detailPenerimaan', 'jumlah_diterima')
                ->get();

            $selesaiSemua = $semuaDetail->every(
                fn (DetailPo $d): bool => (int) ($d->detail_penerimaan_sum_jumlah_diterima ?? 0) >= (int) $d->jumlah
            );

            if ($selesaiSemua) {
                $po->forceFill(['status' => 'diterima'])->save();
            }

            $pengeluaran = $this->catatPengeluaranOtomatis($po, $penerimaan, $detailMap, $barisTerima, $tanggalTerima);

            return [
                'penerimaan'  => $penerimaan,
                'pengeluaran' => $pengeluaran,
            ];
        });
    }

    /**
     * @param  Collection<int, DetailPo>  $detailMap
     * @param  Collection<int, array{detail_po_id: int|string, jumlah_diterima: int|string}>  $barisTerima
     */
    private function catatPengeluaranOtomatis(
        PurchaseOrder $po,
        PenerimaanBarang $penerimaan,
        Collection $detailMap,
        Collection $barisTerima,
        string $tanggalTerima
    ): ?Pengeluaran {
        $totalBiaya = 0.0;
        $rincian = [];

        foreach ($barisTerima as $it) {
            /** @var DetailPo|null $dpo */
            $dpo = $detailMap->get((int) $it['detail_po_id']);
            if (! $dpo || $dpo->harga_kesepakatan === null) {
                continue;
            }

            $harga = (float) $dpo->harga_kesepakatan;
            $qty = (int) $it['jumlah_diterima'];

            if ($harga <= 0 || $qty <= 0) {
                continue;
            }

            $totalBiaya += round($harga * $qty, 2);
            $namaBarang = $dpo->bahanBaku
                ? $dpo->bahanBaku->nama
                : 'Pigura Standar ' . ($dpo->piguraStandar?->ukuran ?? '-');
            $rincian[] = "{$namaBarang} x{$qty}";
        }

        $totalBiaya = round($totalBiaya, 2);
        if ($totalBiaya <= 0) {
            return null;
        }

        $namaDist = $po->distributor?->nama ?? 'Distributor';
        $keterangan = "Pembelian {$po->no_po} ({$namaDist}) - Penerimaan #{$penerimaan->id}: " . implode(', ', $rincian);

        // dicatat_oleh mengikuti pembuat PO (Pemilik) dan karyawan_id wajib null sesuai CHECK ck_peng_gaji.
        $pengeluaran = new Pengeluaran();
        $pengeluaran->forceFill([
            'dicatat_oleh' => $po->dibuat_oleh,
            'karyawan_id'  => null,
            'kategori'     => 'bahan',
            'tanggal'      => $tanggalTerima,
            'nominal'      => $totalBiaya,
            'keterangan'   => $keterangan,
        ])->save();

        return $pengeluaran;
    }
}
