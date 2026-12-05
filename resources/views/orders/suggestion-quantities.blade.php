@if($pedido->ativo && $pedido->status === 'Sugestão em aberto' && $pedido->componentes_sugeridos !== null)
<div class="suggestion-quantities">
    <p><strong>Quantidades sugeridas</strong></p>
    <table>
        <thead><tr><th>Componente</th><th>Solicitado</th><th>Sugerido</th></tr></thead>
        <tbody>
        @php $sugeridos = collect($pedido->componentes_sugeridos)->keyBy('id'); @endphp
        @foreach($pedido->componentes as $componente)
            <tr><td>{{ $componente->name }}</td><td>{{ $componente->pivot->quantidade }} Un</td><td>{{ $sugeridos[$componente->id]['quantidade'] ?? 0 }} Un</td></tr>
        @endforeach
        </tbody>
    </table>
    <p class="readonly-note">As quantidades serão atualizadas ao aceitar. O estoque será conferido novamente nessa etapa.</p>
</div>
@endif
