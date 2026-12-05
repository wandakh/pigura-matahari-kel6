<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\ModelPiguraRequest;
use App\Models\ModelPigura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ModelPiguraController extends Controller
{
    // View: crm.model-pigura.index — $models (paginator, ada warna_count), $filter ('1' | '0' | null)
    public function index(Request $request)
    {
        $filter = $request->query('aktif');

        $models = ModelPigura::query()
            ->when(in_array($filter, ['0', '1'], true), fn ($q) => $q->where('aktif', $filter === '1'))
            ->withCount('warna')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('crm.model-pigura.index', compact('models', 'filter'));
    }

    // View: crm.model-pigura.create
    public function create()
    {
        return view('crm.model-pigura.create');
    }

    public function store(ModelPiguraRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            // butuh `php artisan storage:link` agar foto bisa diakses dari browser
            $data['foto'] = $request->file('foto')->store('model-pigura', 'public');
        }
        $data['aktif'] = true;

        $model = new ModelPigura();
        $model->forceFill($data)->save();

        return redirect()->route('crm.model-pigura.index')->with('sukses', 'Model pigura ditambahkan.');
    }

    // View: crm.model-pigura.edit — $modelPigura
    public function edit(ModelPigura $modelPigura)
    {
        return view('crm.model-pigura.edit', ['modelPigura' => $modelPigura]);
    }

    public function update(ModelPiguraRequest $request, ModelPigura $modelPigura)
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            if ($modelPigura->foto) {
                Storage::disk('public')->delete($modelPigura->foto);
            }
            $data['foto'] = $request->file('foto')->store('model-pigura', 'public');
        }

        $modelPigura->forceFill($data)->save();

        return redirect()->route('crm.model-pigura.index')->with('sukses', 'Model pigura diperbarui.');
    }

    // Tidak ada hapus: model sudah dirujuk detail_pesanan, jadi cukup dinonaktifkan.
    public function toggleAktif(ModelPigura $modelPigura)
    {
        $modelPigura->aktif = ! $modelPigura->aktif;
        $modelPigura->save();

        return back()->with('sukses', $modelPigura->aktif ? 'Model diaktifkan.' : 'Model dinonaktifkan.');
    }
}
