<div class="personal-fields" id="personal-fields">

    @php
        $fields = [
            'name' => ['NOME COMPLETO', 'personal-field--full'],
            'dt_nasc' => ['DATA DE NASCIMENTO', ''],
            'cpf' => ['CPF', ''],
            'email' => ['E-MAIL INSTITUCIONAL', 'personal-field--full'],
        ];

        if ((int) $user->tipo === 0) {
            $fields['matricula'] = ['MATRÍCULA', ''];
        }

        $fields['telefone'] = [
            'TELEFONE',
            (int) $user->tipo === 1 ? 'personal-field--phone' : ''
        ];
    @endphp

    @foreach($fields as $campo => [$label, $modifier])

        @if(
            $is_own_profile ||
            auth()->user()->isAdmin() ||
            in_array($campo, ['name', 'email', 'telefone'])
        )

            @if($editing && $campo !== 'email')

                <label class="personal-field {{ $modifier }}">
                    <strong>{{ $label }}:</strong>

                    <input
                        form="profile-form"
                        type="{{ $campo === 'dt_nasc' ? 'date' : 'text' }}"
                        name="{{ $campo }}"
                        value="{{ old($campo, $user->$campo) }}"
                        @required($campo === 'name')
                        maxlength="255"
                    >
                </label>

            @else

                <p class="personal-field {{ $modifier }}">
                    <strong>{{ $label }}:</strong>

                    {{ $campo === 'dt_nasc' && $user->$campo
                        ? \Carbon\Carbon::parse($user->$campo)->format('d/m/Y')
                        : ($user->$campo ?? '')
                    }}
                </p>

            @endif

        @endif

    @endforeach

</div>

{{-- GERENCIAMENTO DO TIPO DE CONTA --}}
@if(
    $editing &&
    auth()->user()->isSuperAdmin() &&
    !$is_own_profile &&
    !$user->isSuperAdmin()
)

    <section class="account-role-management">

        <div class="account-role-heading">
            <i class="fa-solid fa-user-shield"></i>

            <div>
                <h2>Permissões da conta</h2>
                <p>Altere o nível de acesso deste usuário no ByteShelf.</p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('users.role.update', $user->id) }}"
            class="account-role-form"
            data-confirm="Tem certeza que deseja alterar o tipo de conta deste usuário?"
        >

            @csrf
            @method('PATCH')

            <div class="account-role-field">

                <label for="tipo-conta">Tipo de conta</label>

                <select name="tipo" id="tipo-conta" required>

                    <option
                        value="0"
                        @selected((int) $user->tipo === 0)
                    >
                        Usuário comum
                    </option>

                    <option
                        value="1"
                        @selected((int) $user->tipo === 1)
                    >
                        Administrador
                    </option>

                </select>

            </div>

            <button type="submit" class="account-role-button">
                <i class="fa-solid fa-floppy-disk"></i>
                Salvar permissão
            </button>

        </form>

        @error('tipo')
            <p class="account-role-error">{{ $message }}</p>
        @enderror

        @error('role')
            <p class="account-role-error">{{ $message }}</p>
        @enderror

    </section>

@endif
