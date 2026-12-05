@props(['id', 'label' => 'Menu', 'icon' => 'fa-bars', 'prontoNoInicio' => false])

<button type="button" class="account-menu-shortcut" data-edge-menu-shortcut
        aria-controls="{{ $id }}" aria-haspopup="dialog" aria-expanded="false" aria-label="{{ $label }}" @if(!$prontoNoInicio) hidden @endif>
    <i class="fa-solid {{ $icon }}" aria-hidden="true"></i> <span>{{ $label }}</span>
</button>