<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Keuangan\PengeluaranRequest;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Http\Request;

// Pengeluaran (pemilik saja).
class PengeluaranController extends Controller
{
    // View: keuangan.pengeluaran.index — $pengeluaran (paginator), $total (jumlah sesuai filter),
    //       $bulan ('YYYY-MM'), $kategori (atau null), $kategoriList
    public function index(Request $request)
    {
        $data = $request->validate([
            'bulan'    => ['nullable', 'date_format:Y-m'],
            'kategori' => ['nullable', 'in:' . implode(',', PengeluaranRequest::KATEGORI)],
        ]);

        $bulan = $data['bulan'] ?? now()->format('Y-m');
        $kategori = $data['kategori'] ?? null;
        [$tahun, $bln] = explode('-', $bulan);

        $query = Pengeluaran::with('karyawan')
            ->whereYear('tanggal', (int) $tahun)->whereMonth('tanggal', (int) $bln)
            ->when($kategori, fn ($q, $k) => $q->where('kategori', $k));

        $total = (clone $query)->sum('nominal');
        $pengeluaran = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('keuangan.pengeluaran.index', [
            'pengeluaran'  => $pengeluaran,
            'total'        => (float) $total,
            'bulan'        => $bulan,
            'kategori'     => $kategori,
            'kategoriList' => PengeluaranRequest::KATEGORI,
        ]);
    }

    // View: keuangan.pengeluaran.create — $karyawan (akun berperan karyawan, untuk kategori gaji), $kategoriList
    public function create()
    {
        return view('keuangan.pengeluaran.create', $this->dataForm());
    }

    public function store(PengeluaranRequest $request)
    {
        $pengeluaran = new Pengeluaran();
        $pengeluaran->forceFill($this->siapkan($request->validated()) + ['dicatat_oleh' => auth()->id()])->save();

        return redirect()->route('keuangan.pengeluaran.index')->with('sukses', 'Pengeluaran dicatat.');
    }

    // View: keuangan.pengeluaran.edit — $pengeluaran, $karyawan, $kategoriList
    public function edit(Pengeluaran $pengeluaran)
    {
        return view('keuangan.pengeluaran.edit', $this->dataForm() + ['pengeluaran' => $pengeluaran]);
    }

    public function update(PengeluaranRequest $request, Pengeluaran $pengeluaran)
    {
        $pengeluaran->forceFill($this->siapkan($request->validated()))->save();

        return redirect()->route('keuangan.pengeluaran.index')->with('sukses', 'Pengeluaran diperbarui.');
    }

    public function destroy(Pengeluaran $pengeluaran)
    {
        $pengeluaran->delete(); // tidak ada tabel yang merujuk pengeluaran, aman dihapus

        return redirect()->route('keuangan.pengeluaran.index')->with('sukses', 'Pengeluaran dihapus.');
    }

    // karyawan_id hanya berlaku untuk kategori gaji; selain itu dikosongkan.
    private function siapkan(array $data): array
    {
        if ($data['kategori'] !== 'gaji') {
            $data['karyawan_id'] = null;
        }

        return $data;
    }

    private function dataForm(): array
    {
        return [
            'karyawan'     => User::where('role', 'karyawan')->orderBy('nama')->get(['id', 'nama']),
            'kategoriList' => PengeluaranRequest::KATEGORI,
        ];
    }
}
