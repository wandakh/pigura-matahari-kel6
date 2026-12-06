<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ModelPigura;
use App\Models\WarnaPigura;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarnaPiguraController extends Controller
{
    // View: crm.warna.index — $modelPigura, $warna (koleksi)
    public function index(ModelPigura $modelPigura)
    {
        $warna = $modelPigura->warna()->orderBy('nama_warna')->get();

        return view('crm.warna.index', compact('modelPigura', 'warna'));
    }

    public function store(Request $request, ModelPigura $modelPigura)
    {
        // nama warna tidak boleh kembar dalam satu model (UNIQUE model_id + nama_warna di database)
        $data = $request->validate(['nama_warna' => [
            'required', 'string', 'max:50',
            Rule::unique('warna_pigura', 'nama_warna')->where('model_id', $modelPigura->id),
        ]]);

        $warna = new WarnaPigura();
        $warna->forceFill(['model_id' => $modelPigura->id, 'nama_warna' => $data['nama_warna']])->save();

        return redirect()->route('crm.model-pigura.warna.index', $modelPigura)->with('sukses', 'Warna ditambahkan.');
    }

    // View: crm.warna.edit — $modelPigura, $warna
    public function edit(ModelPigura $modelPigura, WarnaPigura $warna)
    {
        $this->pastikanMilikModel($modelPigura, $warna);

        return view('crm.warna.edit', compact('modelPigura', 'warna'));
    }

    public function update(Request $request, ModelPigura $modelPigura, WarnaPigura $warna)
    {
        $this->pastikanMilikModel($modelPigura, $warna);
        $data = $request->validate(['nama_warna' => [
            'required', 'string', 'max:50',
            Rule::unique('warna_pigura', 'nama_warna')->where('model_id', $modelPigura->id)->ignore($warna->id),
        ]]);

        $warna->forceFill(['nama_warna' => $data['nama_warna']])->save();

        return redirect()->route('crm.model-pigura.warna.index', $modelPigura)->with('sukses', 'Warna diperbarui.');
    }

    public function destroy(ModelPigura $modelPigura, WarnaPigura $warna)
    {
        $this->pastikanMilikModel($modelPigura, $warna);

        try {
            $warna->delete();
        } catch (QueryException $e) {
            // FK dari detail_pesanan menolak penghapusan warna yang pernah dipesan.
            return back()->withErrors(['hapus' => 'Warna ini sudah dipakai di pesanan, tidak bisa dihapus.']);
        }

        return back()->with('sukses', 'Warna dihapus.');
    }

    private function pastikanMilikModel(ModelPigura $modelPigura, WarnaPigura $warna): void
    {
        abort_unless((int) $warna->model_id === (int) $modelPigura->id, 404);
    }
}
