@extends('layouts.shop')

@section('title', 'Košík')
@section('page', 'checkout')

@section('content')
<div class="sf-shell page">
    <nav class="breadcrumbs" aria-label="Omrvinky">
        <a href="{{ url('/') }}">Domov</a>
        <svg class="i"><use href="#i-chevron"/></svg>
        <span aria-current="page">Košík</span>
    </nav>

    <div class="page-head">
        <div>
            <p class="eyebrow">Simulácia nákupu</p>
            <h1>Tvoj košík</h1>
            <p class="page-head__lead">Uprav počty kusov a dokonči objednávku. Pri sume nad {{ config('scratch.min_order_total') }} € získaš stierací žreb.</p>
        </div>
    </div>

    <form class="layout" method="POST" action="{{ route('checkout.store') }}" data-checkout novalidate>
        @csrf

        <section class="card cart" aria-labelledby="cart-title">
            <header class="card__head">
                <span class="card__icon"><svg class="i"><use href="#i-bag"/></svg></span>
                <div>
                    <h2 id="cart-title">Produkty v košíku</h2>
                    <p>Ceny sú ilustračné – ide iba o simuláciu objednávky.</p>
                </div>
            </header>

            <div class="lines" data-lines></div>

            @error('qty')
                <p class="form-error" role="alert"><svg class="i"><use href="#i-alert"/></svg><span>{{ $message }}</span></p>
            @enderror

            <div class="coupon-field" data-coupon-box>
                <label for="coupon">Zľavový kupón</label>
                <div class="coupon-field__row">
                    <input id="coupon" name="coupon" type="text" autocomplete="off" spellcheck="false"
                           placeholder="napr. EPIC-2EUR-7KQ9MX" maxlength="32">
                    <button type="button" class="btn btn--ghost" data-action="apply-coupon">Uplatniť</button>
                    <button type="button" class="btn btn--text" data-action="remove-coupon" hidden>Odstrániť</button>
                </div>
                <p class="coupon-field__message" data-coupon-message aria-live="polite"></p>
            </div>
        </section>

        <aside class="sidebar">
            <section class="card summary" aria-labelledby="summary-title">
                <h2 id="summary-title">Súhrn objednávky</h2>
                <div data-summary></div>
                <div class="scratch-progress" data-scratch-progress aria-live="polite"></div>
                <button type="submit" class="btn btn--primary btn--lg btn--block">
                    <svg class="i"><use href="#i-check"/></svg>
                    <span>Dokončiť objednávku</span>
                </button>
                <p class="summary__legal">Odoslaním objednávky nič neplatíš – ide o demo.</p>
            </section>
        </aside>
    </form>
</div>

<script>
    window.__SCRATCH__ = @json($bootstrap);
</script>
@endsection
