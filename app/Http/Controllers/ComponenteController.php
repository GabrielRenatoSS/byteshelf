<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Componente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ComponenteController extends Controller
{
    public function index(Request $request)
    {
        $query = Componente::query();

        if ($request->filled('pesquisa')) {
            $query->where('name', 'like', '%' . $request->pesquisa . '%');
        }

        if ($request->filled('categoria')) {
            $query->where('categoria_id', $request->categoria);
        }

        $categorias = Categoria::orderBy('name')->get();

        if ($request->boolean('estragados') &&
            (int) auth()->user()->tipo === 1) {
            $query->where('qt_estragada', '>', 0);
        }

        $componentes = $query->paginate(12)->withQueryString();
        $tipoUsuario = auth()->user()->tipo;

        if ($tipoUsuario == 0) {
            return view('catalogo_usuario', compact('componentes', 'categorias'));
        }

        return view('catalogo', compact('componentes', 'categorias'));
    }

    public function create(Request $request)
    {
        return $this->index($request);
    }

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
            Componente::create(
                $this->armazenarFotos($request, $data)
            );
        });

        return redirect()->route('catalogo')
            ->with('success', 'Componente cadastrado.');
    }

    public function show(string $id)
    {
        Componente::findOrFail($id);

        return view(
            auth()->user()->tipo === 1
                ? 'catalogo'
                : 'catalogo_usuario',
            [
                'componentes' => Componente::whereKey($id)->paginate(12),
                'categorias' => Categoria::orderBy('name')->get(),
            ]
        );
    }

    public function edit(string $id)
    {
        Componente::findOrFail($id);

        return view('catalogo', [
            'componentes' => Componente::whereKey($id)->paginate(12),
            'categorias' => Categoria::orderBy('name')->get(),
        ]);
    }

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

            'remover_fotos' => 'sometimes|array|max:4',
            'remover_fotos.*' => 'required|string|in:foto1,foto2,foto3,foto4',
        ]);

        $removerCampos = array_values(array_unique(
            $data['remover_fotos'] ?? []
        ));

        unset($data['remover_fotos']);

        // Arquivos enviados pelo formulário.
        $novasFotos = array_values(array_filter(
            $request->file('fotos', [])
        ));

        // Compatibilidade com uploads individuais foto1, foto2 etc.
        $uploadsPorCampo = [];

        foreach (range(1, 4) as $numero) {
            $campo = 'foto' . $numero;

            if ($request->hasFile($campo)) {
                $uploadsPorCampo[$campo] = $request->file($campo);
            }

            unset($data[$campo]);
        }

        $data = array_filter($data, function ($value) {
            return !is_null($value);
        });

        $arquivosNovos = [];

        try {
            $arquivosAntigos = DB::transaction(
                function () use (
                    $componente,
                    $data,
                    $request,
                    $removerCampos,
                    $novasFotos,
                    $uploadsPorCampo,
                    &$arquivosNovos
                ) {
                    $locked = Componente::lockForUpdate()
                        ->findOrFail($componente->id);

                    // Preserva a validação do estoque reservado.
                    $merged = array_merge($locked->toArray(), $data);

                    $reservado = $locked->pedidos()
                        ->where('ativo', 1)
                        ->where('estoque_reservado', 1)
                        ->sum('pedido_componentes.quantidade');

                    if (
                        $merged['qt_total'] <
                        $merged['qt_disponivel'] +
                        $merged['qt_estragada'] +
                        $reservado
                    ) {
                        throw ValidationException::withMessages([
                            'qt_total' =>
                                'O estoque deve incluir os componentes em pedidos ativos.',
                        ]);
                    }

                    $atualizacoesFotos = [];
                    $arquivosAntigos = [];

                    // Marca as fotografias selecionadas para remoção.
                    foreach ($removerCampos as $campo) {
                        $anterior = $locked->{$campo};

                        if ($anterior) {
                            $arquivosAntigos[] = $anterior;
                            $atualizacoesFotos[$campo] = null;
                        }
                    }

                    // Substituições feitas diretamente por campo.
                    foreach ($uploadsPorCampo as $campo => $arquivo) {
                        $anterior = $locked->{$campo};

                        if ($anterior) {
                            $arquivosAntigos[] = $anterior;
                        }

                        $caminho = $arquivo->store(
                            'fotos_componentes',
                            'public'
                        );

                        if (!$caminho) {
                            throw new \RuntimeException(
                                'Não foi possível armazenar a imagem.'
                            );
                        }

                        $arquivosNovos[] = $caminho;
                        $atualizacoesFotos[$campo] = $caminho;
                    }

                    // Localiza os espaços livres para novas fotografias.
                    $slotsDisponiveis = [];

                    foreach (range(1, 4) as $numero) {
                        $campo = 'foto' . $numero;

                        $valorAtual = array_key_exists(
                            $campo,
                            $atualizacoesFotos
                        )
                            ? $atualizacoesFotos[$campo]
                            : $locked->{$campo};

                        if (
                            !$valorAtual &&
                            !array_key_exists($campo, $uploadsPorCampo)
                        ) {
                            $slotsDisponiveis[] = $campo;
                        }
                    }

                    // Impede ultrapassar quatro imagens.
                    if (count($novasFotos) > count($slotsDisponiveis)) {
                        throw ValidationException::withMessages([
                            'fotos' =>
                                'O componente pode possuir no máximo quatro imagens. Remova uma imagem antes de adicionar outra.',
                        ]);
                    }

                    // Salva as novas imagens nos espaços disponíveis.
                    foreach ($novasFotos as $indice => $arquivo) {
                        $campo = $slotsDisponiveis[$indice];

                        $caminho = $arquivo->store(
                            'fotos_componentes',
                            'public'
                        );

                        if (!$caminho) {
                            throw new \RuntimeException(
                                'Não foi possível armazenar a imagem.'
                            );
                        }

                        $arquivosNovos[] = $caminho;
                        $atualizacoesFotos[$campo] = $caminho;
                    }

                    // Atualiza os dados e as fotografias.
                    $locked->update(
                        array_merge($data, $atualizacoesFotos)
                    );

                    return $arquivosAntigos;
                }
            );
        } catch (Throwable $exception) {
            // Se o banco falhar, remove somente os arquivos recém-criados.
            foreach (array_unique($arquivosNovos) as $arquivo) {
                Storage::disk('public')->delete($arquivo);
            }

            throw $exception;
        }

        // Só exclui arquivos antigos depois que a transação foi concluída.
        foreach (array_unique($arquivosAntigos) as $arquivo) {
            $aindaUtilizada = Componente::query()
                ->where(function ($query) use ($arquivo) {
                    foreach (range(1, 4) as $numero) {
                        $query->orWhere('foto' . $numero, $arquivo);
                    }
                })
                ->exists();

            if (!$aindaUtilizada) {
                Storage::disk('public')->delete($arquivo);
            }
        }

        return redirect()->route(
            'catalogo',
            str_contains((string) url()->previous(), 'estragados=1')
                ? ['estragados' => 1]
                : []
        )->with('success', 'Componente atualizado com sucesso.');
    }

    public function destroy(Componente $componente)
    {
        if ($componente->pedidos()->where('ativo', 1)->exists()) {
            return back()->withErrors([
                'componente' => 'Este componente está em um pedido ativo.',
            ]);
        }

        $componente->delete();

        return back();
    }

    public function estragados()
    {
        return redirect()->route('catalogo', [
            'estragados' => 1,
        ]);
    }

    private function validarFotos(Request $request): void
    {
        $request->validate([
            'fotos' => 'sometimes|array|max:4',
            'fotos.*' => 'image|max:2048',
        ]);
    }

    private function armazenarFotos(
        Request $request,
        array $data,
        ?Componente $componente = null
    ): array {
        foreach (range(1, 4) as $numero) {
            $campo = 'foto' . $numero;

            $arquivo = $request->file($campo)
                ?? ($request->file('fotos', [])[$numero - 1] ?? null);

            if (!$arquivo) {
                continue;
            }

            $data[$campo] = $arquivo->store(
                'fotos_componentes',
                'public'
            );

            $anterior = $componente?->$campo;

            if ($anterior) {
                DB::afterCommit(
                    fn () => Storage::disk('public')->delete($anterior)
                );
            }
        }

        return $data;
    }

    private function validarEstoque(array $dados): void
    {
        if (
            $dados['qt_total'] <
            $dados['qt_disponivel'] + $dados['qt_estragada']
        ) {
            throw ValidationException::withMessages([
                'qt_total' =>
                    'O total deve incluir os disponíveis e estragados.',
            ]);
        }
    }
}
