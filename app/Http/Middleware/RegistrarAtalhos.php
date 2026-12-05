<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrarAtalhos
{
    private const COMUNS = [
        'pedidos.index' => 'Consulte seus pedidos',
        'catalogo' => 'Explore o catálogo',
        'prazos.index' => 'Confira seus prazos',
        'notificacoes.index' => 'Veja suas notificações',
        'perfil' => 'Acesse seu perfil',
        'carrinho' => 'Abra o carrinho',
        'propostas.index' => 'Proponha uma doação',
        'users.adms' => 'Contate o laboratório',
        'regulamento.show' => 'Leia o regulamento',
    ];

    private const ADMIN = [
        'pedidos.index' => 'Acesse os pedidos dos usuários',
        'reservas' => 'Consulte suas reservas',
        'componente.create' => 'Cadastre novos componentes',
        'users.create' => 'Cadastre novos usuários',
        'users.index' => 'Consulte os usuários',
        'relatorios.index' => 'Veja os relatórios',
        'propostas.index' => 'Acompanhe as doações',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $usuario = $request->user();
        $rota = $request->route()?->getName();

        if ($usuario && $request->isMethod('GET') && $response->isSuccessful()
            && isset(self::paginas((int) $usuario->tipo)[$rota])) {
            $chave = 'atalhos.'.$usuario->id;
            $visitas = $request->session()->get($chave, []);
            $visitas[$rota] = ($visitas[$rota] ?? 0) + 1;
            $request->session()->put($chave, $visitas);
        }

        return $response;
    }

    public static function atalhos(Request $request): array
    {
        $usuario = $request->user();
        $paginas = self::paginas((int) $usuario->tipo);
        $visitas = $request->session()->get('atalhos.'.$usuario->id, []);

        // Empates mantêm a ordem dos atalhos iniciais.
        uksort($paginas, fn ($a, $b) => ($visitas[$b] ?? 0) <=> ($visitas[$a] ?? 0));

        return array_slice($paginas, 0, 4, true);
    }

    private static function paginas(int $tipo): array
    {
        return $tipo === 1 ? self::ADMIN + self::COMUNS : self::COMUNS;
    }
}
