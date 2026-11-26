import { api } from './api';
import { emojiHtml } from './emoji';
import { escapeHtml, formatEur, icon } from './ui';

const eur = (cents) => formatEur(cents / 100);

/**
 * Simulácia košíka: počty kusov, kupón zo žrebu, súčty a ukazovateľ,
 * koľko ešte chýba do žrebu. Objednávka sa odosiela klasickým formulárom
 * a server sumy prepočíta znova (klient je iba náhľad).
 */
export function initCheckout(config) {
  const form = document.querySelector('[data-checkout]');
  const linesEl = form.querySelector('[data-lines]');
  const summaryEl = form.querySelector('[data-summary]');
  const progressEl = form.querySelector('[data-scratch-progress]');
  const couponInput = form.querySelector('[name="coupon"]');
  const couponBox = form.querySelector('[data-coupon-box]');
  const couponMsg = form.querySelector('[data-coupon-message]');
  const submit = form.querySelector('[type="submit"]');

  const state = {
    products: config.products.map((p) => ({ ...p })),
    coupon: config.coupon,
  };

  /* ---------- výpočty ---------- */

  const totals = () => {
    const subtotal = state.products.reduce((acc, p) => acc + p.price * p.qty, 0);
    const discount = state.coupon?.type === 'discount' ? Math.min(state.coupon.value, subtotal) : 0;
    const total = subtotal - discount;
    return { subtotal, discount, total, eligible: total > config.threshold };
  };

  /* ---------- vykresľovanie ---------- */

  function renderLines() {
    linesEl.innerHTML = state.products.map((p) => `
      <div class="line ${p.qty === 0 ? 'line--empty' : ''}" data-sku="${p.sku}">
        <span class="line__thumb">${emojiHtml(p.emoji)}</span>
        <span class="line__info">
          <b>${escapeHtml(p.name)}</b>
          <small>${escapeHtml(p.variant)} · ${eur(p.price)}</small>
        </span>
        <span class="stepper" role="group" aria-label="Počet kusov ${escapeHtml(p.name)}">
          <button type="button" data-step="-1" aria-label="Odobrať kus" ${p.qty === 0 ? 'disabled' : ''}>−</button>
          <input type="number" name="qty[${p.sku}]" value="${p.qty}" min="0" max="${config.maxQty}" inputmode="numeric" aria-label="Počet kusov">
          <button type="button" data-step="1" aria-label="Pridať kus" ${p.qty >= config.maxQty ? 'disabled' : ''}>+</button>
        </span>
        <strong class="line__total">${eur(p.price * p.qty)}</strong>
      </div>`).join('');
  }

  function renderSummary() {
    const t = totals();
    const c = state.coupon;
    const missing = Math.max(0, config.threshold + 1 - t.total);

    summaryEl.innerHTML = `
      <div class="summary__row"><span>Medzisúčet</span><span>${eur(t.subtotal)}</span></div>
      ${c?.type === 'discount' ? `<div class="summary__row summary__row--discount"><span>Kupón ${escapeHtml(c.label)}</span><span>−${eur(t.discount)}</span></div>` : ''}
      ${c?.type === 'gift' ? `<div class="summary__row summary__row--discount"><span>${emojiHtml(c.emoji, 'emoji--xs')} ${escapeHtml(c.label)}</span><span>zadarmo</span></div>` : ''}
      <div class="summary__row"><span>Doprava</span><span>${t.subtotal >= 5000 ? 'zadarmo' : 'vypočítame v ďalšom kroku'}</span></div>
      <div class="summary__row summary__row--total"><span>Spolu</span><span>${eur(t.total)}</span></div>`;

    const pct = Math.min(100, (t.total / (config.threshold + 1)) * 100);
    progressEl.classList.toggle('is-eligible', t.eligible);
    progressEl.innerHTML = t.eligible
      ? `${emojiHtml('🎟️', 'emoji--sm')}<div><b>K objednávke získaš stierací žreb!</b><span>Vyhraj zľavu až 7 € alebo darček k ďalšej objednávke.</span></div>`
      : `${emojiHtml('🎟️', 'emoji--sm')}<div><b>Nakúp ešte za ${eur(missing)} a získaš stierací žreb</b><span>Žreb dostane každá objednávka nad ${eur(config.threshold)}${t.discount ? ' (po odpočítaní zľavy)' : ''}.</span>
           <span class="meter" aria-hidden="true"><i style="width:${pct}%"></i></span></div>`;

    submit.disabled = t.subtotal === 0;
  }

  function renderCoupon(error = null) {
    const c = state.coupon;
    couponBox.classList.toggle('is-applied', Boolean(c));
    couponBox.classList.toggle('is-invalid', Boolean(error));
    couponInput.readOnly = Boolean(c);
    form.querySelector('[data-action="apply-coupon"]').hidden = Boolean(c);
    form.querySelector('[data-action="remove-coupon"]').hidden = !c;

    if (error) {
      couponMsg.innerHTML = `${icon('alert')}<span>${escapeHtml(error)}</span>`;
    } else if (c) {
      const what = c.type === 'discount' ? `zľava ${eur(c.value)}` : `${escapeHtml(c.label.toLowerCase())} zadarmo`;
      couponMsg.innerHTML = `${icon('check')}<span>Kupón uplatnený – ${what}. Platí do ${escapeHtml(c.expires_at_human)}.</span>`;
    } else {
      couponMsg.innerHTML = '<span>Máš kupón zo stieracieho žrebu? Zadaj ho sem.</span>';
    }
  }

  const render = () => { renderLines(); renderSummary(); };

  /* ---------- udalosti ---------- */

  linesEl.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-step]');
    if (!btn) return;
    const product = state.products.find((p) => p.sku === btn.closest('[data-sku]').dataset.sku);
    product.qty = Math.max(0, Math.min(config.maxQty, product.qty + Number(btn.dataset.step)));
    render();
    linesEl.querySelector(`[data-sku="${product.sku}"] [data-step="${btn.dataset.step}"]`)?.focus();
  });

  linesEl.addEventListener('change', (event) => {
    const input = event.target.closest('input');
    if (!input) return;
    const product = state.products.find((p) => p.sku === input.closest('[data-sku]').dataset.sku);
    product.qty = Math.max(0, Math.min(config.maxQty, Math.round(Number(input.value) || 0)));
    render();
  });

  async function applyCoupon() {
    const code = couponInput.value.trim().toUpperCase();
    if (!code) return renderCoupon('Zadaj kód kupónu.');
    const button = form.querySelector('[data-action="apply-coupon"]');
    button.disabled = true;
    try {
      const { coupon } = await api(config.routes.coupon.replace('__CODE__', encodeURIComponent(code)));
      state.coupon = coupon;
      couponInput.value = coupon.code;
      renderCoupon();
      renderSummary();
    } catch (error) {
      renderCoupon(error.message);
    } finally {
      button.disabled = false;
    }
  }

  form.querySelector('[data-action="apply-coupon"]').addEventListener('click', applyCoupon);
  couponInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
      if (!state.coupon) applyCoupon();
    }
  });
  form.querySelector('[data-action="remove-coupon"]').addEventListener('click', () => {
    state.coupon = null;
    couponInput.value = '';
    renderCoupon();
    renderSummary();
    couponInput.focus();
  });

  form.addEventListener('submit', (event) => {
    // kupón zadaný, ale neoverený → najprv ho over
    if (!state.coupon && couponInput.value.trim()) {
      event.preventDefault();
      applyCoupon();
      return;
    }
    submit.disabled = true;
    submit.querySelector('span').textContent = 'Odosielam…';
  });

  couponInput.value = state.coupon?.code ?? config.couponCode ?? '';
  render();
  renderCoupon(config.couponError);
}
