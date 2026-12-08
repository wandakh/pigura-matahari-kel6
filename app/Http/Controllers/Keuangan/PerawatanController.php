<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\JadwalPerawatan;
use App\Models\RiwayatPerawatan;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Karyawan (dan pemilik) mengonfirmasi perawatan yang sudah dikerjakan.
// Dikerjakan prosedur sp_konfirmasi_perawatan: mencatat riwayat DAN menggeser tanggal_berikutnya dalam satu transaksi.
// Jangan insert riwayat_perawatan / update jadwal sendiri, dan jangan panggil di dalam DB::transaction
// (prosedur punya START TRANSACTION sendiri).
class PerawatanController extends Controller
{
    // View: keuangan.perawatan.index — $jatuhTempo (dari v_pengingat_perawatan: id, tugas, tanggal_berikutnya)
    public function index()
    {
        return view('keuangan.perawatan.index', [
            'jatuhTempo' => DB::table('v_pengingat_perawatan')->orderBy('tanggal_berikutnya')->get(),
        ]);
    }

    // View: keuangan.perawatan.create — $jadwal
    public function create(JadwalPerawatan $jadwal)
    {
        $this->pastikanAktif($jadwal);

        return view('keuangan.perawatan.create', compact('jadwal'));
    }

    public function store(Request $request, JadwalPerawatan $jadwal)
    {
        $this->pastikanAktif($jadwal);

        $data = $request->validate([
            'tanggal_dilaksanakan' => ['required', 'date', 'before_or_equal:today'],
            'catatan'              => ['nullable', 'string'],
        ]);

        try {
            DB::statement('CALL sp_konfirmasi_perawatan(?, ?, ?, ?)', [
                $jadwal->id, auth()->id(), $data['tanggal_dilaksanakan'], $data['catatan'] ?? null,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['perawatan' => PesanDb::ramah($e)]);
        }

        return redirect()->route('keuangan.perawatan.index')->with('sukses', 'Perawatan "' . $jadwal->tugas . '" dikonfirmasi.');
    }

    // View: keuangan.perawatan.riwayat — $jadwal, $riwayat (paginator + pengonfirmasi, terbaru dulu)
    public function riwayat(JadwalPerawatan $jadwal)
    {
        $riwayat = RiwayatPerawatan::with('pengonfirmasi')
            ->where('jadwal_id', $jadwal->id)
            ->orderByDesc('tanggal_dilaksanakan')->orderByDesc('id')
            ->paginate(15);

        return view('keuangan.perawatan.riwayat', compact('jadwal', 'riwayat'));
    }

    private function pastikanAktif(JadwalPerawatan $jadwal): void
    {
        abort_unless($jadwal->aktif, 404);
    }
}
