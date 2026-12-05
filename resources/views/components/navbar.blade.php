<header class="top-nav @yield('nav-class')">
<a class="logo-container" href="{{ route('home') }}" aria-label="Ir para o início"><img src="{{ asset('assets/logo_retangular_azul.jpeg') }}" class="main-logo" alt="ByteShelf"></a>
<nav class="nav-icons" aria-label="Navegação principal">
<a href="{{ route('home') }}" title="Início" aria-label="Início"><i class="fa-solid fa-house"></i></a>
<form method="POST" action="{{ route('logout') }}" data-confirm="Tem certeza que deseja sair da conta?">@csrf<button type="submit" title="Sair da conta" aria-label="Sair da conta"><i class="fa-solid fa-right-from-bracket"></i></button></form>
<a href="{{ route('catalogo') }}" title="Catálogo" aria-label="Catálogo"><i class="fa-solid fa-book-open"></i></a>
<a href="{{ route('perfil') }}" title="Perfil" aria-label="Perfil"><i class="fa-solid fa-user"></i></a>
<a href="{{ route('carrinho') }}" title="Carrinho" aria-label="Carrinho"><i class="fa-solid fa-cart-shopping"></i></a>
</nav></header>

<x-flash />
