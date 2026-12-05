<form class="backend-form" method="POST" enctype="multipart/form-data" action="{{ $componente->exists ? route('componente.update', $componente) : route('componente.store') }}">
@csrf @if($componente->exists) @method('PUT') @endif
<label>Nome<input name="name" value="{{ old('name', $componente->name) }}" maxlength="255" required></label>
<label>Categoria<select name="categoria_id" required><option value="">Selecione</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected(old('categoria_id', $componente->categoria_id) == $categoria->id)>{{ $categoria->name }}</option>@endforeach</select></label>
<div class="linha-informacoes">@foreach(['qt_total' => 'Quantidade total', 'qt_disponivel' => 'Disponível', 'qt_estragada' => 'Estragada'] as $campo => $label)<label>{{ $label }}<input type="number" name="{{ $campo }}" value="{{ old($campo, $componente->$campo ?? 0) }}" min="0" required></label>@endforeach</div>
<label>Descrição<textarea name="descricao" maxlength="1000" required>{{ old('descricao', $componente->descricao) }}</textarea></label>
@foreach(range(1,4) as $numero)<label>Foto {{ $numero }}<input type="file" name="foto{{ $numero }}" accept="image/*"></label>@endforeach
<button class="btnSalvar" type="submit">Salvar componente</button>
</form>
