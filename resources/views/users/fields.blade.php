<div class="personal-fields" id="personal-fields">
@php $fields=['name'=>['NOME COMPLETO','personal-field--full'],'dt_nasc'=>['DATA DE NASCIMENTO',''],'cpf'=>['CPF',''],'email'=>['E-MAIL INSTITUCIONAL','personal-field--full']]; if($user->tipo === 0) $fields['matricula']=['MATRÍCULA','']; $fields['telefone']=['TELEFONE',$user->tipo === 1 ? 'personal-field--phone' : '']; @endphp
@foreach($fields as $campo=>[$label,$modifier])
@if($is_own_profile || auth()->user()->tipo === 1 || in_array($campo,['name','email','telefone']))
@if($editing && $campo !== 'email')<label class="personal-field {{ $modifier }}"><strong>{{ $label }}:</strong> <input form="profile-form" type="{{ $campo === 'dt_nasc' ? 'date' : 'text' }}" name="{{ $campo }}" value="{{ old($campo,$user->$campo) }}" @required($campo === 'name') maxlength="255"></label>@else<p class="personal-field {{ $modifier }}"><strong>{{ $label }}:</strong> {{ $campo === 'dt_nasc' && $user->$campo ? \Carbon\Carbon::parse($user->$campo)->format('d/m/Y') : ($user->$campo ?? '') }}</p>@endif
@endif @endforeach
</div>
