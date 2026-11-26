@extends('layouts.shop')

@section('title', 'Nastavenie stieracieho žrebu')
@section('page', 'settings')

@section('content')
<div class="sf-shell page">
    <nav class="breadcrumbs" aria-label="Omrvinky">
        <a href="{{ url('/') }}">Domov</a>
        <svg class="i"><use href="#i-chevron"/></svg>
        <a href="#">Marketing</a>
        <svg class="i"><use href="#i-chevron"/></svg>
        <span aria-current="page">Stieracie žreby</span>
    </nav>

    <div class="page-head">
        <div>
            <p class="eyebrow">Vernostný program</p>
            <h1>Nastavenie stieracieho žrebu</h1>
            <p class="page-head__lead">Vytvor výhry, nastav ich pravdepodobnosť a pozri si výsledný žreb.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('checkout.create') }}" class="btn btn--ghost btn--lg">
                <svg class="i"><use href="#i-cart"/></svg>
                <span>Simulovať objednávku</span>
            </a>
            <button type="button" class="btn btn--primary btn--lg" data-action="show-ticket"
                    title="Testovací žreb z aktuálneho nastavenia – aj neuloženého">
                <svg class="i"><use href="#i-sparkles"/></svg>
                <span>Zobraziť žreb</span>
            </button>
        </div>
    </div>

    <div class="layout">
        {{-- Editor výhier --}}
        <section class="card prize-card" aria-labelledby="prizes-title">
            <header class="card__head">
                <span class="card__icon"><svg class="i"><use href="#i-gift"/></svg></span>
                <div>
                    <h2 id="prizes-title">Výhry a pravdepodobnosť</h2>
                    <p>Každej výhre priraď unikátne emoji – tri rovnaké na žrebe znamenajú výhru.</p>
                </div>
            </header>

            <div class="prize-table" role="table" aria-label="Zoznam výhier">
                <div class="prize-row prize-row--head" role="row">
                    <span role="columnheader">Emoji</span>
                    <span role="columnheader">Názov výhry</span>
                    <span role="columnheader">Typ</span>
                    <span role="columnheader">Hodnota</span>
                    <span role="columnheader">Šanca</span>
                    <span role="columnheader" class="sr-only">Akcie</span>
                </div>
                <div data-prize-rows></div>
            </div>

            <button type="button" class="add-row" data-action="add-prize">
                <svg class="i"><use href="#i-plus"/></svg>
                Pridať ďalšiu výhru
            </button>

            <div class="sum-box" data-sum-box>
                <div class="sum-box__row">
                    <span class="sum-box__label">
                        <svg class="i" data-sum-icon><use href="#i-check"/></svg>
                        <span data-sum-label>Súčet pravdepodobností</span>
                    </span>
                    <span class="sum-box__actions">
                        <button type="button" class="link-btn" data-action="balance" hidden></button>
                        <strong data-sum-value>0 %</strong>
                    </span>
                </div>
                <div class="sum-bar" data-sum-bar aria-hidden="true"></div>
                <div class="sum-legend" data-sum-legend></div>
            </div>

            <div class="stats" data-stats aria-label="Odhad nákladov žrebu"></div>

            <p class="form-error" data-form-error role="alert" hidden></p>

            <footer class="card__foot">
                <span class="save-state" data-save-state aria-live="polite"></span>
                <button type="button" class="btn btn--text" data-action="discard" hidden>Zahodiť zmeny</button>
                <button type="button" class="btn btn--ghost" data-action="save">
                    <svg class="i"><use href="#i-save"/></svg>
                    Uložiť zmeny
                </button>
            </footer>
        </section>

        <aside class="sidebar">
            <section class="card how">
                <header class="how__head">
                    <span class="how__icon"><svg class="i"><use href="#i-ticket"/></svg></span>
                    <h2>Ako to funguje?</h2>
                </header>
                <ol class="steps">
                    <li><b>Nastav výhry</b><span>Pridaj názov, emoji, typ a šancu.</span></li>
                    <li><b>Vyskúšaj náhľad</b><span>„Zobraziť žreb“ použije aktuálne nastavenie aj bez uloženia.</span></li>
                    <li><b>Ulož a nakupuj</b><span>Zákazník dostane žreb pri objednávke nad {{ config('scratch.min_order_total') }} €.</span></li>
                </ol>
            </section>

            <section class="tip">
                <svg class="i"><use href="#i-bulb"/></svg>
                <div>
                    <b>Tip pre férovú hru</b>
                    <p>Súčet šancí musí byť presne 100 %. Nezabudni zahrnúť aj možnosť bez výhry a sleduj priemernú zľavu na žreb.</p>
                </div>
            </section>

            <section class="card recent" aria-labelledby="recent-title">
                <h2 id="recent-title">Posledné žreby</h2>
                <ul class="recent__list" data-recent-list></ul>
            </section>
        </aside>
    </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite" hidden></div>

<script>
    window.__SCRATCH__ = @json($bootstrap);
</script>
@endsection

@section('modals')
    @include('scratch.modal')
@endsection
