{{-- Zákaznícky pop-up so stieracím žrebom --}}
<div class="scratch-modal" data-scratch-modal data-min-order="{{ config('scratch.min_order_total') }}" hidden>
    <div class="scratch-modal__backdrop" data-close></div>

    <div class="scratch-dialog" role="dialog" aria-modal="true" aria-labelledby="scratch-title" aria-describedby="scratch-lead" tabindex="-1">
        <div class="scratch-dialog__glow" aria-hidden="true"></div>
        <div class="scratch-dialog__confetti" data-confetti aria-hidden="true"></div>

        <button type="button" class="scratch-dialog__sound" data-action="mute" aria-pressed="false" aria-label="Stlmiť zvuk">
            <svg class="i"><use href="#i-volume"/></svg>
        </button>

        <button type="button" class="scratch-dialog__close" data-close aria-label="Zavrieť">
            <svg class="i"><use href="#i-x"/></svg>
        </button>

        <div class="scratch-dialog__brand">
            <span class="spark" aria-hidden="true">✦</span>
            <span class="scratch-dialog__logo">@include('partials.logo')</span>
            <span class="spark" aria-hidden="true">✦</span>
        </div>

        <p class="scratch-dialog__eyebrow">Máme pre teba prekvapenie</p>
        <h2 id="scratch-title" class="scratch-dialog__title">Zotri si svoj <em>žreb</em></h2>
        <p id="scratch-lead" class="scratch-dialog__lead">Nájdi tri rovnaké symboly a odhaľ svoju výhru.</p>

        {{-- Samotný žreb --}}
        <div class="ticket" data-ticket>
            <div class="ticket__inner">
                <div class="ticket__top">
                    <span class="ticket__label">
                        <svg class="i"><use href="#i-ticket"/></svg>Epic žreb
                        <span class="ticket__badge" data-ticket-badge hidden>Test</span>
                    </span>
                    <span class="ticket__number" data-ticket-number>č. ––––</span>
                </div>

                <div class="ticket__play">
                    <div class="ticket__cells" data-cells>
                        <div class="ticket__cell"><span class="ticket__emoji"></span></div>
                        <div class="ticket__cell"><span class="ticket__emoji"></span></div>
                        <div class="ticket__cell"><span class="ticket__emoji"></span></div>
                    </div>
                    <canvas class="ticket__scratch" data-scratch-canvas
                            role="img" aria-label="Strieborná stieracia vrstva – zotri ju myšou alebo prstom"></canvas>
                    {{-- zvýraznenie posledného políčka pri dvoch rovnakých („ešte jedno…“) --}}
                    <div class="ticket__rings" aria-hidden="true">
                        <div class="ticket__ring"><span>Ešte jedno…</span></div>
                        <div class="ticket__ring"><span>Ešte jedno…</span></div>
                        <div class="ticket__ring"><span>Ešte jedno…</span></div>
                    </div>
                    <div class="ticket__loading" data-ticket-loading>
                        <span></span><span></span><span></span>
                    </div>
                </div>

                <div class="ticket__bottom">
                    <span>Tri rovnaké = výhra</span>
                    <span>epicgoods.dev</span>
                </div>
            </div>
        </div>

        {{-- Nápoveda počas stierania --}}
        <div class="scratch-hint" data-hint>
            <span class="scratch-hint__text" aria-live="polite">
                <svg class="i"><use href="#i-mouse"/></svg>
                <span data-hint-text>Podrž a zotieraj striebornú plochu</span>
            </span>
            <span class="scratch-hint__progress" aria-label="Odkryté políčka">
                <i data-dot></i><i data-dot></i><i data-dot></i>
            </span>
            <button type="button" class="scratch-hint__skip" data-action="reveal-all">Odhaliť naraz</button>
        </div>

        {{-- Výsledok po zotretí --}}
        <div class="scratch-result" data-result hidden aria-live="polite"></div>

        <p class="scratch-dialog__note" data-note>Žreb je platný {{ config('scratch.coupon_valid_days') }} dní od vytvorenia objednávky.</p>
    </div>
</div>
