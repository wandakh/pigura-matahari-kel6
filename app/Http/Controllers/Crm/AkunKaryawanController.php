<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\AkunKaryawanRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AkunKaryawanController extends Controller
{
    // View: crm.akun-karyawan.index — $akun (paginator, hanya role karyawan, ada kolom aktif)   [pemilik]
    public function index()
    {
        $akun = User::where('role', 'karyawan')->orderBy('nama')->paginate(15);

        return view('crm.akun-karyawan.index', compact('akun'));
    }

    // View: crm.akun-karyawan.create
    public function create()
    {
        return view('crm.akun-karyawan.create');
    }

    public function store(AkunKaryawanRequest $request)
    {
        $data = $request->validated();

        $user = new User();
        $user->nama = $data['nama'];
        $user->username = $data['username'];
        $user->password = Hash::make($data['password']);
        $user->role = 'karyawan';
        $user->save();

        return redirect()->route('crm.akun-karyawan.index')->with('sukses', 'Akun karyawan dibuat.');
    }

    // View: crm.akun-karyawan.edit — $akun
    public function edit(User $akun)
    {
        $this->pastikanKaryawan($akun);

        return view('crm.akun-karyawan.edit', compact('akun'));
    }

    public function update(AkunKaryawanRequest $request, User $akun)
    {
        $this->pastikanKaryawan($akun);
        $data = $request->validated();

        $akun->nama = $data['nama'];
        $akun->username = $data['username'];
        $akun->save();

        return redirect()->route('crm.akun-karyawan.index')->with('sukses', 'Akun karyawan diperbarui.');
    }

    public function resetPassword(Request $request, User $akun)
    {
        $this->pastikanKaryawan($akun);
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:255', 'confirmed']]);

        $akun->password = Hash::make($data['password']);
        $akun->save();

        $this->cabutSesiPengguna($akun->id);

        Log::warning('Password akun karyawan direset oleh pemilik.', [
            'actor_id' => auth()->id(),
            'target_user_id' => $akun->id,
            'ip' => $request->ip(),
        ]);

        return back()->with('sukses', 'Password karyawan direset.');
    }

    // users sekarang punya kolom aktif: akun yang pernah dipakai transaksi cukup dinonaktifkan (tidak bisa login).
    public function toggleAktif(Request $request, User $akun)
    {
        $this->pastikanKaryawan($akun);

        $akun->aktif = ! $akun->aktif;
        $akun->save();

        if (! $akun->aktif) {
            $this->cabutSesiPengguna($akun->id);
        }

        Log::warning('Status aktif akun karyawan diubah.', [
            'actor_id' => auth()->id(),
            'target_user_id' => $akun->id,
            'aktif' => $akun->aktif,
            'ip' => $request->ip(),
        ]);

        return back()->with('sukses', $akun->aktif ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function destroy(User $akun)
    {
        $this->pastikanKaryawan($akun);

        try {
            $akun->delete();
        } catch (QueryException $e) {
            // Sudah dirujuk tabel lain (pesanan, pembayaran, dst): nonaktifkan saja lewat toggleAktif().
            return back()->withErrors(['hapus' => 'Akun ini sudah punya riwayat transaksi, tidak bisa dihapus. Nonaktifkan saja.']);
        }

        return redirect()->route('crm.akun-karyawan.index')->with('sukses', 'Akun karyawan dihapus.');
    }

    private function cabutSesiPengguna(int $userId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if (Schema::hasTable($table)) {
            DB::table($table)->where('user_id', $userId)->delete();
        }
    }

    // Halaman ini khusus karyawan; akun pemilik/pelanggan tidak boleh disentuh lewat sini.
    private function pastikanKaryawan(User $akun): void
    {
        abort_unless($akun->role === 'karyawan', 404);
    }
}
