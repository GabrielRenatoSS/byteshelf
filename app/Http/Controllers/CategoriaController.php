<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Componente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categorias = Categoria::all();

        return view('categoria.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('categoria.cadastro');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:35|unique:categorias,name',
        ]);

        Categoria::create($data);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Categoria $categoria)
    {
        if ($categoria->name === 'Outros') {
            return back()->withErrors(['categoria' => 'A categoria padrão Outros não pode ser removida.']);
        }
        if ($request->boolean('remanejar')) {
            DB::transaction(function () use ($categoria) {
                $categoria = Categoria::lockForUpdate()->findOrFail($categoria->id);
                $destino = Categoria::firstOrCreate(['name' => 'Outros']);
                $componentes = Componente::where('categoria_id', $categoria->id)->orWhere('id_categoria', $categoria->id)->orderBy('id')->lockForUpdate()->get();
                foreach ($componentes as $componente) {
                    $id = ! $componente->categoria_id || $componente->categoria_id === $categoria->id ? $destino->id : $componente->categoria_id;
                    $componente->forceFill(['categoria_id' => $id, 'id_categoria' => $id])->save();
                }
                $categoria->delete();
            });

            return back()->with('success', 'Categoria removida; os componentes foram preservados em Outros.');
        }
        if (Componente::where('categoria_id', $categoria->id)->orWhere('id_categoria', $categoria->id)->exists()) {
            return back()->withErrors(['categoria' => 'Mova os componentes antes de excluir esta categoria.']);
        }
        $categoria->delete();

        return back();
    }

    public function show(Categoria $categoria)
    {
        return redirect()->route('catalogo', ['categoria' => $categoria->id]);
    }

    public function edit(Categoria $categoria)
    {
        return view('categoria.cadastro', compact('categoria'));
    }

    public function update(Request $request, Categoria $categoria)
    {
        if ($categoria->name === 'Outros' && $request->input('name') !== 'Outros') {
            return back()->withErrors(['categoria' => 'A categoria padrão Outros não pode ser renomeada.']);
        }
        $categoria->update($request->validate(['name' => 'required|string|max:255']));

        return redirect()->route('categoria.index')->with('success', 'Categoria atualizada.');
    }
}
