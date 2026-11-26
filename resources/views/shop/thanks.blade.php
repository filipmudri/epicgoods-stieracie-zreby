@extends('layouts.shop')

@section('title', 'Ďakujeme za objednávku')
@section('page', 'thanks')

@php($eur = fn (int $cents) => \App\Models\Order::eur($cents))

@section('content')
<div class="sf-shell page page--narrow">
    <section class="success-hero">
        <span class="success-hero__icon"><svg class="i"><use href="#i-check"/></svg></span>
        <p class="eyebrow">Objednávka prijatá</p>
        <h1>Ďakujeme za objednávku!</h1>
        <p>Číslo objednávky <b>{{ $order->number }}</b> · potvrdenie by v ostrej prevádzke prišlo e-mailom.</p>
    </section>

    {{-- Banner so žrebom – obsah vykreslí resources/js/thanks.js podľa stavu žrebu --}}
    <section class="ticket-banner" data-ticket-banner aria-live="polite">
        <span class="ticket-banner__art"></span>
    </section>

    <section class="card order-summary" aria-labelledby="order-title">
        <h2 id="order-title">Zhrnutie objednávky</h2>
        <ul class="order-lines">
            @foreach ($order->items as $item)
                <li>
                    <span class="line__thumb" data-emoji="{{ $item['emoji'] }}">{{ $item['emoji'] }}</span>
                    <span class="line__info">
                        <b>{{ $item['name'] }}</b>
                        <small>{{ $item['qty'] }} × {{ $eur($item['price']) }}</small>
                    </span>
                    <strong>{{ $eur($item['total']) }}</strong>
                </li>
            @endforeach
            @if ($order->coupon_type === 'gift')
                <li>
                    <span class="line__thumb" data-emoji="🎁">🎁</span>
                    <span class="line__info">
                        <b>{{ $order->coupon_label }}</b>
                        <small>Kupón {{ $order->coupon_code }}</small>
                    </span>
                    <strong>zadarmo</strong>
                </li>
            @endif
        </ul>
        <dl class="order-totals">
            <div><dt>Medzisúčet</dt><dd>{{ $eur($order->subtotal) }}</dd></div>
            @if ($order->discount > 0)
                <div class="is-discount"><dt>Kupón {{ $order->coupon_code }}</dt><dd>−{{ $eur($order->discount) }}</dd></div>
            @endif
            <div class="is-total"><dt>Spolu</dt><dd>{{ $eur($order->total) }}</dd></div>
        </dl>
        <div class="order-summary__actions">
            <a href="{{ route('checkout.create') }}" class="btn btn--ghost"><svg class="i"><use href="#i-cart"/></svg>Nová objednávka</a>
            <a href="{{ route('scratch.settings.edit') }}" class="btn btn--text">Späť do administrácie</a>
        </div>
    </section>
</div>

<script>
    window.__SCRATCH__ = @json($bootstrap);
</script>
@endsection

@section('modals')
    @include('scratch.modal')
@endsection
