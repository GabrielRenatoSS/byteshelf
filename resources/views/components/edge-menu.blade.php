@props(['id', 'target', 'title', 'shortcut' => true])

<button type="button" class="account-menu-edge" data-edge-menu-target="{{ $target }}"
        aria-controls="{{ $id }}" aria-haspopup="dialog" aria-expanded="false" hidden>
    <i class="fa-solid fa-bars" aria-hidden="true"></i> {{ $title }}
</button>
@if ($shortcut)
    <x-edge-menu-shortcut :id="$id" />
@endif
<dialog id="{{ $id }}" class="sidebar account-menu-drawer" aria-labelledby="{{ $id }}-title">
    <header class="account-menu-drawer-header">
        <h2 id="{{ $id }}-title">{{ $title }}</h2>
        <form method="dialog">
            <button type="submit" aria-label="Fechar menu" autofocus>
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </form>
    </header>
</dialog>