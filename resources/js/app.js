import { ApiError, api } from './api';
import { initCheckout } from './checkout';
import { emojiHtml, hydrateEmoji } from './emoji';
import { PrizeEditor } from './prize-editor';
import { ScratchModal } from './scratch-modal';
import { initThanks } from './thanks';
import { escapeHtml, toast } from './ui';

/* ---------- Administrácia ---------- */

function renderRecent(list, tickets) {
  if (!tickets.length) {
    list.innerHTML = '<li class="recent__empty">Zatiaľ žiadne zotreté žreby. Klikni na „Zobraziť žreb“ alebo nasimuluj objednávku.</li>';
    return;
  }

  list.innerHTML = tickets.map((t) => `
    <li class="recent__item">
      <span class="recent__emoji">${emojiHtml(t.emoji)}</span>
      <span>
        <b>${escapeHtml(t.name)}</b>
        <code>${t.coupon_code ? escapeHtml(t.coupon_code) : `žreb č. ${escapeHtml(t.number)}`}</code>
        <small>${t.is_preview ? 'Testovací náhľad' : `Objednávka ${escapeHtml(t.order_number ?? '')}`}${t.coupon_used ? ' · kupón použitý' : ''}</small>
      </span>
      <span class="recent__badge ${t.won ? '' : 'recent__badge--lost'}">${t.won ? 'Výhra' : 'Prehra'}</span>
    </li>`).join('');
}

function initSettings(config) {
  const editorRoot = document.querySelector('.prize-card');
  const modalRoot = document.querySelector('[data-scratch-modal]');
  const editor = new PrizeEditor(editorRoot, config);

  const recentList = document.querySelector('[data-recent-list]');
  let recent = [...config.recentTickets];
  renderRecent(recentList, recent);

  const modal = new ScratchModal(modalRoot, {
    onRevealed: (result) => {
      recent = [result, ...recent.filter((t) => t.uuid !== result.uuid)].slice(0, 6);
      renderRecent(recentList, recent);
    },
  });

  // „Zobraziť žreb“ = testovací žreb z AKTUÁLNEHO stavu formulára (bez uloženia)
  document.querySelector('[data-action="show-ticket"]').addEventListener('click', () => {
    modal.open({
      load: () => api(config.routes.preview, { method: 'POST', body: editor.payload() }).then((d) => d.ticket),
      onLoadError: (error) => {
        if (!(error instanceof ApiError) || error.status !== 422 || !Object.keys(error.errors).length) return false;
        editor.applyErrors(error.errors);
        document.querySelector('.field--invalid, [data-form-error]:not([hidden])')
          ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        toast('Žreb sa nedá vygenerovať – oprav nastavenia výhier.', { error: true });
        return true;
      },
    });
  });

  window.addEventListener('beforeunload', (event) => {
    if (editor.dirty) event.preventDefault();
  });

  window.epicScratch = { editor, modal };
}

/* ---------- Štart ---------- */

function init() {
  hydrateEmoji();
  const config = window.__SCRATCH__;
  const page = document.body.dataset.page;

  if (page === 'settings' && config) initSettings(config);
  if (page === 'checkout' && config) initCheckout(config);
  if (page === 'thanks' && config) initThanks(config);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
