<?php
/**
 * Menambahkan method relasi Eloquent ke model di app/Models tanpa menimpa isi yang sudah ada.
 * - Idempotent: method yang namanya sudah ada dilewati.
 * - Nama kelas dicari dari nama file (DetailPo atau DetailPO sama saja).
 * Pakai dari root project:
 *     php tools/add_relations.php --dry-run    (lihat dulu, tidak ada file berubah)
 *     php tools/add_relations.php
 * Kalau hasilnya tidak sesuai: git checkout app/Models
 */

$dry = in_array('--dry-run', $argv, true);
$dir = getcwd() . '/app/Models';

if (! is_dir($dir)) {
    fwrite(STDERR, "Jalankan dari root project Laravel (app/Models tidak ditemukan).\n");
    exit(1);
}

function norm(string $s): string
{
    return strtolower(str_replace('_', '', $s));
}

$files = [];
foreach (glob($dir . '/*.php') as $f) {
    $files[norm(basename($f, '.php'))] = $f;
}

// [model, nama_method, tipe, model_tujuan, foreign_key]
$spec = [
    ['user', 'pelanggan', 'hasOne', 'pelanggan', 'user_id'],
    ['user', 'promosi', 'hasMany', 'promosi', 'dibuat_oleh'],
    ['user', 'pesananDicatat', 'hasMany', 'pesanan', 'dicatat_oleh'],
    ['user', 'pembayaranDicatat', 'hasMany', 'pembayaran', 'dicatat_oleh'],
    ['user', 'purchaseOrder', 'hasMany', 'purchaseorder', 'dibuat_oleh'],
    ['user', 'penerimaanBarang', 'hasMany', 'penerimaanbarang', 'diterima_oleh'],
    ['user', 'pengeluaranDicatat', 'hasMany', 'pengeluaran', 'dicatat_oleh'],
    ['user', 'pengeluaranGaji', 'hasMany', 'pengeluaran', 'karyawan_id'],
    ['user', 'mutasiStok', 'hasMany', 'mutasistok', 'dicatat_oleh'],
    ['user', 'riwayatPerawatan', 'hasMany', 'riwayatperawatan', 'dikonfirmasi_oleh'],
    ['pelanggan', 'user', 'belongsTo', 'user', 'user_id'],
    ['pelanggan', 'sumberInfo', 'belongsTo', 'sumberinfo', 'sumber_info_id'],
    ['pelanggan', 'pesanan', 'hasMany', 'pesanan', 'pelanggan_id'],
    ['sumberinfo', 'pelanggan', 'hasMany', 'pelanggan', 'sumber_info_id'],
    ['modelpigura', 'warna', 'hasMany', 'warnapigura', 'model_id'],
    ['modelpigura', 'detailPesanan', 'hasMany', 'detailpesanan', 'model_id'],
    ['warnapigura', 'modelPigura', 'belongsTo', 'modelpigura', 'model_id'],
    ['warnapigura', 'detailPesanan', 'hasMany', 'detailpesanan', 'warna_id'],
    ['promosi', 'pembuat', 'belongsTo', 'user', 'dibuat_oleh'],
    ['pesanan', 'pelanggan', 'belongsTo', 'pelanggan', 'pelanggan_id'],
    ['pesanan', 'pencatat', 'belongsTo', 'user', 'dicatat_oleh'],
    ['pesanan', 'detail', 'hasMany', 'detailpesanan', 'pesanan_id'],
    ['pesanan', 'pembayaran', 'hasMany', 'pembayaran', 'pesanan_id'],
    ['detailpesanan', 'pesanan', 'belongsTo', 'pesanan', 'pesanan_id'],
    ['detailpesanan', 'modelPigura', 'belongsTo', 'modelpigura', 'model_id'],
    ['detailpesanan', 'warna', 'belongsTo', 'warnapigura', 'warna_id'],
    ['detailpesanan', 'piguraStandar', 'belongsTo', 'pigurastandar', 'pigura_standar_id'],
    ['detailpesanan', 'mutasiStok', 'hasMany', 'mutasistok', 'detail_pesanan_id'],
    ['pembayaran', 'pesanan', 'belongsTo', 'pesanan', 'pesanan_id'],
    ['pembayaran', 'pencatat', 'belongsTo', 'user', 'dicatat_oleh'],
    ['pigurastandar', 'detailPesanan', 'hasMany', 'detailpesanan', 'pigura_standar_id'],
    ['pigurastandar', 'mutasiStok', 'hasMany', 'mutasistok', 'pigura_standar_id'],
    ['bahanbaku', 'detailPo', 'hasMany', 'detailpo', 'bahan_baku_id'],
    ['bahanbaku', 'mutasiStok', 'hasMany', 'mutasistok', 'bahan_baku_id'],
    ['distributor', 'purchaseOrder', 'hasMany', 'purchaseorder', 'distributor_id'],
    ['purchaseorder', 'distributor', 'belongsTo', 'distributor', 'distributor_id'],
    ['purchaseorder', 'pembuat', 'belongsTo', 'user', 'dibuat_oleh'],
    ['purchaseorder', 'detail', 'hasMany', 'detailpo', 'po_id'],
    ['purchaseorder', 'penerimaan', 'hasMany', 'penerimaanbarang', 'po_id'],
    ['detailpo', 'purchaseOrder', 'belongsTo', 'purchaseorder', 'po_id'],
    ['detailpo', 'bahanBaku', 'belongsTo', 'bahanbaku', 'bahan_baku_id'],
    ['detailpo', 'detailPenerimaan', 'hasMany', 'detailpenerimaan', 'detail_po_id'],
    ['penerimaanbarang', 'purchaseOrder', 'belongsTo', 'purchaseorder', 'po_id'],
    ['penerimaanbarang', 'penerima', 'belongsTo', 'user', 'diterima_oleh'],
    ['penerimaanbarang', 'detail', 'hasMany', 'detailpenerimaan', 'penerimaan_id'],
    ['detailpenerimaan', 'penerimaan', 'belongsTo', 'penerimaanbarang', 'penerimaan_id'],
    ['detailpenerimaan', 'detailPo', 'belongsTo', 'detailpo', 'detail_po_id'],
    ['detailpenerimaan', 'mutasiStok', 'hasMany', 'mutasistok', 'detail_penerimaan_id'],
    ['mutasistok', 'bahanBaku', 'belongsTo', 'bahanbaku', 'bahan_baku_id'],
    ['mutasistok', 'piguraStandar', 'belongsTo', 'pigurastandar', 'pigura_standar_id'],
    ['mutasistok', 'detailPenerimaan', 'belongsTo', 'detailpenerimaan', 'detail_penerimaan_id'],
    ['mutasistok', 'detailPesanan', 'belongsTo', 'detailpesanan', 'detail_pesanan_id'],
    ['mutasistok', 'pencatat', 'belongsTo', 'user', 'dicatat_oleh'],
    ['pengeluaran', 'pencatat', 'belongsTo', 'user', 'dicatat_oleh'],
    ['pengeluaran', 'karyawan', 'belongsTo', 'user', 'karyawan_id'],
    ['jadwalperawatan', 'riwayat', 'hasMany', 'riwayatperawatan', 'jadwal_id'],
    ['riwayatperawatan', 'jadwal', 'belongsTo', 'jadwalperawatan', 'jadwal_id'],
    ['riwayatperawatan', 'pengonfirmasi', 'belongsTo', 'user', 'dikonfirmasi_oleh'],
];

$byModel = [];
foreach ($spec as $row) {
    $byModel[$row[0]][] = $row;
}

$added = 0;
$skipped = 0;
$missing = [];

foreach ($byModel as $model => $rows) {
    if (! isset($files[$model])) {
        $missing[$model] = true;
        continue;
    }

    $file = $files[$model];
    $src = file_get_contents($file);
    $stem = basename($file, '.php');
    $blocks = '';

    foreach ($rows as $row) {
        $method = $row[1];
        $kind = $row[2];
        $target = $row[3];
        $fk = $row[4];

        if (! isset($files[$target])) {
            $missing[$target] = true;
            continue;
        }

        if (preg_match('/function\s+' . preg_quote($method, '/') . '\s*\(/', $src)) {
            $skipped++;
            echo '  lewati  ' . $stem . '::' . $method . "() sudah ada\n";
            continue;
        }

        $cls = basename($files[$target], '.php');
        $relType = ucfirst($kind);

        $blocks .= "\n"
            . '    public function ' . $method . '(): \Illuminate\Database\Eloquent\Relations\\' . $relType . "\n"
            . "    {\n"
            . '        return $this->' . $kind . '(\App\Models\\' . $cls . "::class, '" . $fk . "');\n"
            . "    }\n";

        $added++;
        echo '  tambah  ' . $stem . '::' . $method . '() -> ' . $cls . ' (' . $kind . ', ' . $fk . ")\n";
    }

    if ($blocks !== '') {
        $trimmed = rtrim($src);
        $pos = strrpos($trimmed, '}');
        $new = rtrim(substr($trimmed, 0, $pos)) . "\n\n    // --- Relasi (tools/add_relations.php) ---" . $blocks . "}\n";
        if (! $dry) {
            file_put_contents($file, $new);
        }
    }
}

echo "\nSelesai" . ($dry ? ' (dry-run, tidak ada file diubah)' : '') . ": $added method ditambah, $skipped dilewati.\n";
if ($missing) {
    echo 'PERHATIAN, file model tidak ditemukan untuk: ' . implode(', ', array_keys($missing)) . "\n";
}
