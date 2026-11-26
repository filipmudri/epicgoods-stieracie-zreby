import { emojiHtml } from './emoji';
import { ScratchModal } from './scratch-modal';
import { escapeHtml, formatEur, icon } from './ui';

/**
 * Ďakovná stránka: banner so žrebom k objednávke. Žreb je k objednávke
 * pevne priradený – po zatvorení a znovuotvorení je to stále ten istý
 * (aj s už zotretými políčkami).
 */
export function initThanks(config) {
  const banner = document.querySelector('[data-ticket-banner]');
  const modalRoot = document.querySelector('[data-scratch-modal]');
  const ticket = config.ticket;
  if (!banner) return;

  if (!ticket) {
    const missing = config.threshold + 1 - config.order.total;
    banner.className = 'ticket-banner ticket-banner--none';
    banner.innerHTML = `
      <span class="ticket-banner__art">${emojiHtml('🎟️')}</span>
      <div class="ticket-banner__text">
        <b>Táto objednávka nemá stierací žreb</b>
        <p>Žreb dostane každá objednávka nad ${escapeHtml(formatEur(config.threshold / 100))}. Tejto chýbalo ${escapeHtml(formatEur(missing / 100))}.</p>
      </div>
      <a class="btn btn--ghost" href="${escapeHtml(config.checkoutUrl)}">Nová objednávka</a>`;
    return;
  }

  const modal = new ScratchModal(modalRoot, {
    onProgress: (t, cells) => { ticket.revealed_cells = cells; render(); },
    onRevealed: (result) => { ticket.result = result; ticket.revealed_cells = [0, 1, 2]; render(); },
  });

  // modal si ticket mení (revealed_cells/result) – posielame mu kópiu
  const open = () => modal.open({ ticket: structuredClone(ticket) });

  function render() {
    const result = ticket.result;
    const done = (ticket.revealed_cells ?? []).length;
    let title;
    let text;
    let action;
    let art = emojiHtml('🎟️');

    if (result?.won) {
      art = emojiHtml(result.emoji);
      title = `Tvoja výhra: ${escapeHtml(result.name)}`;
      text = result.coupon_used
        ? `Kupón <code>${escapeHtml(result.coupon_code)}</code> je už uplatnený. Vďaka!`
        : `Kupón <code>${escapeHtml(result.coupon_code)}</code> uplatníš pri ďalšej objednávke do ${escapeHtml(result.expires_at_human)}.`;
      action = (result.apply_url
        ? `<a class="btn btn--primary" href="${escapeHtml(result.apply_url)}">${icon('cart')} Uplatniť v košíku</a>`
        : '') + '<button type="button" class="btn btn--ghost" data-open-ticket>Pozrieť žreb</button>';
    } else if (result) {
      title = 'Tentokrát bez výhry';
      text = `Nevadí – pri ďalšej objednávke nad ${escapeHtml(formatEur(config.threshold / 100))} dostaneš nový žreb.`;
      action = '<button type="button" class="btn btn--ghost" data-open-ticket>Pozrieť žreb</button>';
    } else if (done > 0) {
      title = 'Žreb na teba čaká';
      text = `Odkryté ${done} z 3 políčok. Dokonči ho a zisti, či vyhrávaš.`;
      action = `<button type="button" class="btn btn--primary" data-open-ticket>${icon('sparkles')} Pokračovať v stieraní</button>`;
    } else {
      title = 'Za túto objednávku máš stierací žreb!';
      text = 'Nájdi tri rovnaké symboly a vyhraj zľavu až 7 € alebo darček k ďalšej objednávke.';
      action = `<button type="button" class="btn btn--primary" data-open-ticket>${icon('sparkles')} Zotrieť žreb</button>`;
    }

    banner.className = `ticket-banner${result?.won ? ' ticket-banner--won' : ''}`;
    banner.innerHTML = `
      <span class="ticket-banner__art">${art}</span>
      <div class="ticket-banner__text">
        <span class="ticket-banner__eyebrow">Stierací žreb č. ${escapeHtml(ticket.number)}</span>
        <b>${title}</b>
        <p>${text}</p>
      </div>
      <div class="ticket-banner__actions">${action}</div>`;
  }

  banner.addEventListener('click', (event) => {
    if (event.target.closest('[data-open-ticket]')) open();
  });

  render();

  // Nový, ešte nezačatý žreb ukážeme automaticky (ako na skutočnom e-shope).
  if (!ticket.result && !(ticket.revealed_cells ?? []).length) {
    setTimeout(open, 700);
  }
}
