<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Componente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ComponenteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Componente::query();

        if ($request->filled('pesquisa')) {
            $query->where('name', 'like', '%'.$request->pesquisa.'%');
        }

        if ($request->filled('categoria')) {
            $query->where('categoria_id', $request->categoria);
        }

        $categorias = Categoria::orderBy('name')->get();
        if ($request->boolean('estragados') && (int) auth()->user()->tipo === 1) {
            $query->where('qt_estragada', '>', 0);
        }
        $componentes = $query->paginate(12)->withQueryString();
        $tipoUsuario = auth()->user()->tipo;

        if ($tipoUsuario == 0) {
            return view('catalogo_usuario', compact('componentes', 'categorias'));
        }

        return view('catalogo', compact('componentes', 'categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        return $this->index($request);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->validarFotos($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'descricao' => 'required|string|max:1000',
            'qt_total' => 'required|integer|min:0',
            'qt_disponivel' => 'required|integer|min:0',
            'qt_estragada' => 'required|integer|min:0',
            'foto1' => 'nullable|image|max:2048',
            'foto2' => 'nullable|image|max:2048',
            'foto3' => 'nullable|image|max:2048',
            'foto4' => 'nullable|image|max:2048',
            'categoria_id' => 'required|integer|exists:categorias,id',
        ]);

        $this->validarEstoque($data);
        DB::transaction(function () use ($request, $data) {
            Componente::create($this->armazenarFotos($request, $data));
        });

        return redirect()->route('catalogo')->with('success', 'Componente cadastrado.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $componente = Componente::findOrFail($id);

        return view(auth()->user()->tipo === 1 ? 'catalogo' : 'catalogo_usuario', ['componentes' => Componente::whereKey($id)->paginate(12), 'categorias' => Categoria::orderBy('name')->get()]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Componente::findOrFail($id);

        return view('catalogo', ['componentes' => Componente::whereKey($id)->paginate(12), 'categorias' => Categoria::orderBy('name')->get()]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $componente = Componente::findOrFail($id);
        $this->validarFotos($request);
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:1000',
            'qt_total' => 'nullable|integer|min:0',
            'qt_disponivel' => 'nullable|integer|min:0',
            'qt_estragada' => 'nullable|integer|min:0',
            'categoria_id' => 'nullable|integer|exists:categorias,id',
            'foto1' => 'nullable|image|max:2048',
            'foto2' => 'nullable|image|max:2048',
            'foto3' => 'nullable|image|max:2048',
            'foto4' => 'nullable|image|max:2048',
        ]);

        $data = array_filter($data, function ($value) {
            return ! is_null($value);
        });

        DB::transaction(function () use ($componente, $data, $request) {
            $locked = Componente::lockForUpdate()->findOrFail($componente->id);
            $merged = array_merge($locked->toArray(), $data);
            $reservado = $locked->pedidos()->where('ativo', 1)->where('estoque_reservado', 1)->sum('pedido_componentes.quantidade');
            if ($merged['qt_total'] < $merged['qt_disponivel'] + $merged['qt_estragada'] + $reservado) {
                throw ValidationException::withMessages(['qt_total' => 'O estoque deve incluir os componentes em pedidos ativos.']);
            }
            $locked->update($this->armazenarFotos($request, $data, $locked));
        });

        return redirect()->route('catalogo', str_contains((string) url()->previous(), 'estragados=1') ? ['estragados' => 1] : [])->with('success', 'Componente atualizado com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Componente $componente)
    {
        if ($componente->pedidos()->where('ativo', 1)->exists()) {
            return back()->withErrors(['componente' => 'Este componente está em um pedido ativo.']);
        }
        $componente->delete();

        return back();
    }

    public function estragados()
    {
        return redirect()->route('catalogo', ['estragados' => 1]);
    }

    private function validarFotos(Request $request): void
    {
        $request->validate(['fotos' => 'sometimes|array|max:4', 'fotos.*' => 'image|max:2048']);
    }

    private function armazenarFotos(Request $request, array $data, ?Componente $componente = null): array
    {
        foreach (range(1, 4) as $numero) {
            $campo = 'foto'.$numero;
            $arquivo = $request->file($campo) ?? ($request->file('fotos', [])[$numero - 1] ?? null);
            if (! $arquivo) {
                continue;
            }
            $data[$campo] = $arquivo->store('fotos_componentes', 'public');
            $anterior = $componente?->$campo;
            if ($anterior) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($anterior));
            }
        }

        return $data;
    }

    private function validarEstoque(array $dados): void
    {
        if ($dados['qt_total'] < $dados['qt_disponivel'] + $dados['qt_estragada']) {
            throw ValidationException::withMessages(['qt_total' => 'O total deve incluir os disponíveis e estragados.']);
        }
    }
}
