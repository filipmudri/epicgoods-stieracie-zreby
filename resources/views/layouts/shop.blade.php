<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f50057">
    <title>@yield('title', 'EPICGOODS') · EPICGOODS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-page="@yield('page')">
    @include('partials.icons')

    {{-- Prepínač demo stránok (nie je súčasť dizajnu e-shopu) --}}
    <nav class="demo-bar" aria-label="Demo">
        <span class="demo-bar__tag">Demo</span>
        <a href="{{ route('scratch.settings.edit') }}" @class(['is-active' => request()->routeIs('scratch.settings.*')])>
            <svg class="i"><use href="#i-settings"/></svg>Administrácia žrebu
        </a>
        <a href="{{ route('checkout.create') }}" @class(['is-active' => request()->routeIs('checkout.*')])>
            <svg class="i"><use href="#i-cart"/></svg>Zákazník: košík a objednávka
        </a>
    </nav>

    {{-- Promo lišta (rovnaká ako na epicgoods.dev) --}}
    <div class="sf-promo" role="region" aria-label="Výhody nákupu">
        <div class="sf-promo__track">
            <span><svg class="i"><use href="#i-truck"/></svg>Doprava zadarmo od 50 €</span>
            <span><svg class="i"><use href="#i-clock"/></svg>Expedujeme najneskôr nasledujúci pracovný deň</span>
            <span><svg class="i"><use href="#i-shield"/></svg>100 % originálne importy</span>
            <span><svg class="i"><use href="#i-gift"/></svg>Darček ku každej objednávke</span>
        </div>
    </div>

    <header class="sf-header">
        <div class="sf-shell sf-header__main">
            <a href="{{ url('/') }}" class="sf-logo" aria-label="EPICGOODS – domov">
                @include('partials.logo')
            </a>

            <form class="sf-search" role="search" onsubmit="return false">
                <input type="search" placeholder="Hľadať epické produkty..." aria-label="Hľadať">
                <button type="submit" aria-label="Hľadať"><svg class="i"><use href="#i-search"/></svg></button>
            </form>

            <nav class="sf-account" aria-label="Účet">
                <a href="#"><svg class="i"><use href="#i-user"/></svg><span>Prihlásiť sa</span></a>
                <a href="#"><svg class="i"><use href="#i-heart"/></svg><span>Obľúbené</span></a>
                <a href="#" class="sf-account__cart"><svg class="i"><use href="#i-cart"/></svg><b>0</b><span>Košík</span></a>
            </nav>
        </div>

        <nav class="sf-nav" aria-label="Kategórie">
            <div class="sf-shell sf-nav__inner">
                <a href="#">Novinky</a>
                <a href="#">Nápoje</a>
                <a href="#">Sladkosti</a>
                <a href="#">Slané</a>
                <a href="#">Mystery boxy</a>
                <a href="#">Darčeky</a>
                <a href="#">Výpredaj</a>
                <a href="#">Značky</a>
                <a href="#">Akcie</a>
            </div>
        </nav>
    </header>

    <main class="sf-main">
        @yield('content')
    </main>

    <footer class="sf-footer">
        <div class="sf-shell sf-footer__inner">
            <a href="{{ url('/') }}" class="sf-logo sf-logo--sm" aria-label="EPICGOODS">
                @include('partials.logo')
            </a>
            <p>Demo konfigurátora stieracích žrebov · © {{ date('Y') }} EPICGOODS</p>
        </div>
    </footer>

    @yield('modals')
</body>
</html>
