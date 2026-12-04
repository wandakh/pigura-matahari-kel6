#!/usr/bin/env python3
"""
Menambahkan method relasi Eloquent ke model di app/Models/ tanpa menimpa isi yang sudah ada.
- Idempotent: method yang sudah ada (nama sama) dilewati.
- Nama kelas dicari dari nama file (tidak peduli DetailPo / DetailPO).
Pemakaian (dari root project Laravel):
    python3 tools/add_relations.py --dry-run     # lihat apa yang akan ditambah
    python3 tools/add_relations.py               # tulis ke file
"""
import re, sys
from pathlib import Path

MODELS = Path("app/Models")
DRY = "--dry-run" in sys.argv

# (model, nama_method, tipe, model_tujuan, foreign_key)   -- semua nama dinormalisasi huruf kecil tanpa "_"
SPEC = [
    ("user", "pelanggan", "hasOne", "pelanggan", "user_id"),
    ("user", "promosi", "hasMany", "promosi", "dibuat_oleh"),
    ("user", "pesananDicatat", "hasMany", "pesanan", "dicatat_oleh"),
    ("user", "pembayaranDicatat", "hasMany", "pembayaran", "dicatat_oleh"),
    ("user", "purchaseOrder", "hasMany", "purchaseorder", "dibuat_oleh"),
    ("user", "penerimaanBarang", "hasMany", "penerimaanbarang", "diterima_oleh"),
    ("user", "pengeluaranDicatat", "hasMany", "pengeluaran", "dicatat_oleh"),
    ("user", "pengeluaranGaji", "hasMany", "pengeluaran", "karyawan_id"),
    ("user", "mutasiStok", "hasMany", "mutasistok", "dicatat_oleh"),
    ("user", "riwayatPerawatan", "hasMany", "riwayatperawatan", "dikonfirmasi_oleh"),

    ("pelanggan", "user", "belongsTo", "user", "user_id"),
    ("pelanggan", "sumberInfo", "belongsTo", "sumberinfo", "sumber_info_id"),
    ("pelanggan", "pesanan", "hasMany", "pesanan", "pelanggan_id"),

    ("sumberinfo", "pelanggan", "hasMany", "pelanggan", "sumber_info_id"),

    ("modelpigura", "warna", "hasMany", "warnapigura", "model_id"),
    ("modelpigura", "detailPesanan", "hasMany", "detailpesanan", "model_id"),

    ("warnapigura", "modelPigura", "belongsTo", "modelpigura", "model_id"),
    ("warnapigura", "detailPesanan", "hasMany", "detailpesanan", "warna_id"),

    ("promosi", "pembuat", "belongsTo", "user", "dibuat_oleh"),

    ("pesanan", "pelanggan", "belongsTo", "pelanggan", "pelanggan_id"),
    ("pesanan", "pencatat", "belongsTo", "user", "dicatat_oleh"),
    ("pesanan", "detail", "hasMany", "detailpesanan", "pesanan_id"),
    ("pesanan", "pembayaran", "hasMany", "pembayaran", "pesanan_id"),

    ("detailpesanan", "pesanan", "belongsTo", "pesanan", "pesanan_id"),
    ("detailpesanan", "modelPigura", "belongsTo", "modelpigura", "model_id"),
    ("detailpesanan", "warna", "belongsTo", "warnapigura", "warna_id"),
    ("detailpesanan", "piguraStandar", "belongsTo", "pigurastandar", "pigura_standar_id"),
    ("detailpesanan", "mutasiStok", "hasMany", "mutasistok", "detail_pesanan_id"),

    ("pembayaran", "pesanan", "belongsTo", "pesanan", "pesanan_id"),
    ("pembayaran", "pencatat", "belongsTo", "user", "dicatat_oleh"),

    ("pigurastandar", "detailPesanan", "hasMany", "detailpesanan", "pigura_standar_id"),
    ("pigurastandar", "mutasiStok", "hasMany", "mutasistok", "pigura_standar_id"),

    ("bahanbaku", "detailPo", "hasMany", "detailpo", "bahan_baku_id"),
    ("bahanbaku", "mutasiStok", "hasMany", "mutasistok", "bahan_baku_id"),

    ("distributor", "purchaseOrder", "hasMany", "purchaseorder", "distributor_id"),

    ("purchaseorder", "distributor", "belongsTo", "distributor", "distributor_id"),
    ("purchaseorder", "pembuat", "belongsTo", "user", "dibuat_oleh"),
    ("purchaseorder", "detail", "hasMany", "detailpo", "po_id"),
    ("purchaseorder", "penerimaan", "hasMany", "penerimaanbarang", "po_id"),

    ("detailpo", "purchaseOrder", "belongsTo", "purchaseorder", "po_id"),
    ("detailpo", "bahanBaku", "belongsTo", "bahanbaku", "bahan_baku_id"),
    ("detailpo", "detailPenerimaan", "hasMany", "detailpenerimaan", "detail_po_id"),

    ("penerimaanbarang", "purchaseOrder", "belongsTo", "purchaseorder", "po_id"),
    ("penerimaanbarang", "penerima", "belongsTo", "user", "diterima_oleh"),
    ("penerimaanbarang", "detail", "hasMany", "detailpenerimaan", "penerimaan_id"),

    ("detailpenerimaan", "penerimaan", "belongsTo", "penerimaanbarang", "penerimaan_id"),
    ("detailpenerimaan", "detailPo", "belongsTo", "detailpo", "detail_po_id"),
    ("detailpenerimaan", "mutasiStok", "hasMany", "mutasistok", "detail_penerimaan_id"),

    ("mutasistok", "bahanBaku", "belongsTo", "bahanbaku", "bahan_baku_id"),
    ("mutasistok", "piguraStandar", "belongsTo", "pigurastandar", "pigura_standar_id"),
    ("mutasistok", "detailPenerimaan", "belongsTo", "detailpenerimaan", "detail_penerimaan_id"),
    ("mutasistok", "detailPesanan", "belongsTo", "detailpesanan", "detail_pesanan_id"),
    ("mutasistok", "pencatat", "belongsTo", "user", "dicatat_oleh"),

    ("pengeluaran", "pencatat", "belongsTo", "user", "dicatat_oleh"),
    ("pengeluaran", "karyawan", "belongsTo", "user", "karyawan_id"),

    ("jadwalperawatan", "riwayat", "hasMany", "riwayatperawatan", "jadwal_id"),

    ("riwayatperawatan", "jadwal", "belongsTo", "jadwalperawatan", "jadwal_id"),
    ("riwayatperawatan", "pengonfirmasi", "belongsTo", "user", "dikonfirmasi_oleh"),
]


def norm(s):
    return s.replace("_", "").lower()


def main():
    if not MODELS.is_dir():
        sys.exit("Jalankan dari root project Laravel (folder app/Models tidak ditemukan).")

    files = {norm(f.stem): f for f in MODELS.glob("*.php")}
    by_model = {}
    for row in SPEC:
        by_model.setdefault(row[0], []).append(row)

    missing, added, skipped = set(), 0, 0
    for model, rows in by_model.items():
        f = files.get(model)
        if f is None:
            missing.add(model)
            continue
        src = f.read_text(encoding="utf-8")
        blocks = []
        for _, method, kind, target, fk in rows:
            if target not in files:
                missing.add(target)
                continue
            if re.search(r"function\s+" + re.escape(method) + r"\s*\(", src):
                skipped += 1
                print(f"  lewati  {f.stem}::{method}() sudah ada")
                continue
            cls = files[target].stem
            rel_type = kind[0].upper() + kind[1:]
            blocks.append(
                f"\n    public function {method}(): \\Illuminate\\Database\\Eloquent\\Relations\\{rel_type}\n"
                f"    {{\n"
                f"        return $this->{kind}(\\App\\Models\\{cls}::class, '{fk}');\n"
                f"    }}\n"
            )
            added += 1
            print(f"  tambah  {f.stem}::{method}() -> {cls} ({kind}, {fk})")
        if blocks:
            pos = src.rstrip().rfind("}")
            new = src[:pos].rstrip() + "\n\n    // --- Relasi (tools/add_relations.py) ---" + "".join(blocks) + "}\n"
            if not DRY:
                f.write_text(new, encoding="utf-8")

    print(f"\nSelesai{' (dry-run, tidak ada file diubah)' if DRY else ''}: {added} method ditambah, {skipped} dilewati.")
    if missing:
        print("PERHATIAN, file model tidak ditemukan untuk:", ", ".join(sorted(missing)))


main()
