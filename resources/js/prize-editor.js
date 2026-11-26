import { api, ApiError } from './api';
import { emojiHtml } from './emoji';
import { openEmojiPicker } from './emoji-picker';
import { escapeHtml, formatEur, formatNumber, icon, toast, toNumber } from './ui';

const BAR_COLORS = ['#f5005e', '#7c3aed', '#ff9d00', '#08a66c', '#0ea5e9', '#ec4899', '#a855f7', '#f97316', '#14b8a6', '#e11d48', '#6366f1', '#84cc16'];
const SUGGESTED_EMOJI = ['🍋', '🍭', '🎁', '🍓', '💎', '🍒', '🍉', '⭐', '🍩', '🍀', '🔥', '👑'];
const AUTO_NAME = /^(Zľava\s*[\d,.]*\s*€?|Darček k objednávke|Bez výhry)?$/;

let uid = 0;
const nextKey = () => `r${++uid}`;

/**
 * Editor výhier: riadky, súčet pravdepodobností, ukladanie cez API.
 */
export class PrizeEditor {
  constructor(root, config) {
    this.root = root;
    this.config = config;
    this.rowsEl = root.querySelector('[data-prize-rows]');
    this.sumBox = root.querySelector('[data-sum-box]');
    this.saveState = root.querySelector('[data-save-state]');
    this.formError = root.querySelector('[data-form-error]');
    this.addButton = root.querySelector('[data-action="add-prize"]');
    this.saveButton = root.querySelector('[data-action="save"]');
    this.discardButton = root.querySelector('[data-action="discard"]');
    this.saved = structuredClone(config.prizes);

    this.rows = config.prizes.map((p) => this.makeRow(p));
    this.errors = {};
    this.dirty = false;
    this.saving = null;

    this.bind();
    this.render();
  }

  makeRow(prize = {}) {
    return {
      key: nextKey(),
      emoji: prize.emoji ?? '',
      name: prize.name ?? '',
      type: prize.type ?? 'discount',
      value: prize.value ?? '',
      probability: prize.probability ?? 0,
      autoName: !prize.name,
    };
  }

  /* ---------- udalosti ---------- */

  bind() {
    this.addButton.addEventListener('click', () => this.addRow());
    this.saveButton.addEventListener('click', () => this.save().catch(() => {}));
    this.discardButton.addEventListener('click', () => this.discard());
    this.sumBox.querySelector('[data-action="balance"]').addEventListener('click', () => this.balance());

    this.rowsEl.addEventListener('input', (event) => {
      const { row, field } = this.locate(event.target);
      if (!row) return;

      if (field === 'name') row.autoName = event.target.value.trim() === '';
      row[field] = event.target.value;

      if (field === 'value' && row.autoName && row.type === 'discount') {
        row.name = this.autoName(row);
        this.rowEl(row).querySelector('[name="name"]').value = row.name;
      }

      this.clearError(row, field);
      this.markDirty();
      this.renderSum();
    });

    this.rowsEl.addEventListener('change', (event) => {
      const { row, field } = this.locate(event.target);
      if (!row || field !== 'type') return;

      row.type = event.target.value;
      if (row.type !== 'discount') row.value = '';
      if (row.autoName || AUTO_NAME.test(row.name.trim())) {
        row.name = this.autoName(row);
        row.autoName = true;
      }
      this.clearError(row, 'value');
      this.renderRow(row);
      this.markDirty();
      this.renderSum();
    });

    this.rowsEl.addEventListener('click', (event) => {
      const button = event.target.closest('button');
      if (!button) return;
      const { row } = this.locate(button);
      if (!row) return;

      if (button.dataset.action === 'remove') this.removeRow(row);
      if (button.dataset.action === 'emoji') {
        openEmojiPicker(button, {
          current: row.emoji,
          taken: this.rows.filter((r) => r !== row).map((r) => r.emoji),
          onSelect: (emoji) => {
            row.emoji = emoji;
            button.innerHTML = emojiHtml(emoji);
            button.setAttribute('aria-label', `Emoji výhry: ${emoji}. Zmeniť`);
            this.clearError(row, 'emoji');
            this.markDirty();
            this.renderSum();
          },
        });
      }
    });
  }

  locate(target) {
    const rowEl = target.closest('[data-key]');
    const row = rowEl && this.rows.find((r) => r.key === rowEl.dataset.key);
    return { row, field: target.name };
  }

  rowEl(row) {
    return this.rowsEl.querySelector(`[data-key="${row.key}"]`);
  }

  autoName(row) {
    if (row.type === 'gift') return 'Darček k objednávke';
    if (row.type === 'none') return 'Bez výhry';
    const value = toNumber(row.value);
    return value ? `Zľava ${formatEur(value).replace(/\s?€/, ' €')}` : 'Zľava';
  }

  addRow() {
    if (this.rows.length >= this.config.limits.maxPrizes) return;

    const used = new Set(this.rows.map((r) => r.emoji));
    const row = this.makeRow({
      emoji: SUGGESTED_EMOJI.find((e) => !used.has(e)) ?? '',
      type: 'discount',
      value: 3,
      probability: 0,
    });
    row.name = this.autoName(row);
    row.autoName = true;

    this.rows.push(row);
    this.markDirty();
    this.render();

    const el = this.rowEl(row);
    el.classList.add('prize-row--new');
    el.querySelector('[name="name"]').focus();
  }

  removeRow(row) {
    if (this.rows.length <= 1) return;
    this.rows = this.rows.filter((r) => r !== row);
    this.errors = {}; // indexy sa posunuli – staré chyby už nesedia
    this.markDirty();
    this.render();
  }

  /** Dorovná súčet na 100 % cez riadok „Bez výhry“ (alebo posledný riadok). */
  balance() {
    const target = this.balanceTarget();
    if (!target) return;
    target.row.probability = target.value;
    this.markDirty();
    this.render();
  }

  balanceTarget() {
    const sum = this.sum();
    if (Math.abs(sum - 100) < 0.001) return null;
    const row = this.rows.find((r) => r.type === 'none') ?? this.rows.at(-1);
    if (!row) return null;
    const value = Math.round(((toNumber(row.probability) ?? 0) + (100 - sum)) * 100) / 100;
    return value >= 0 && value <= 100 ? { row, value } : null;
  }

  sum() {
    return Math.round(this.rows.reduce((acc, r) => acc + (toNumber(r.probability) ?? 0), 0) * 100) / 100;
  }

  /** Vráti formulár do posledného uloženého stavu. */
  discard() {
    this.rows = this.saved.map((p) => this.makeRow(p));
    this.errors = {};
    this.formError.hidden = true;
    this.markDirty(false);
    this.render();
    toast('Zmeny boli zahodené.');
  }

  markDirty(dirty = true) {
    this.dirty = dirty;
    this.discardButton.hidden = !dirty;
    this.saveState.textContent = dirty ? 'Neuložené zmeny' : '';
    this.saveState.classList.toggle('save-state--dirty', dirty);
  }

  /* ---------- ukladanie ---------- */

  payload() {
    return {
      prizes: this.rows.map((r) => ({
        emoji: r.emoji,
        name: r.name.trim(),
        type: r.type,
        value: r.type === 'discount' ? toNumber(r.value) : null,
        probability: toNumber(r.probability),
      })),
    };
  }

  /** Uloží nastavenia. Pri chybe validácie vyznačí polia a vyhodí ApiError. */
  async save({ silent = false } = {}) {
    if (this.saving) return this.saving;

    this.saveButton.disabled = true;
    this.saving = api(this.config.routes.save, { method: 'PUT', body: this.payload() })
      .then((data) => {
        this.errors = {};
        this.formError.hidden = true;
        this.saved = structuredClone(data.prizes);
        this.markDirty(false);
        this.saveState.textContent = 'Všetko uložené';
        this.render();
        if (!silent) toast(data.message ?? 'Uložené.');
        return data;
      })
      .catch((error) => {
        if (error instanceof ApiError && error.status === 422) {
          this.applyErrors(error.errors);
          this.root.querySelector('.field--invalid, [data-form-error]:not([hidden])')
            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          toast('Skontroluj nastavenia výhier.', { error: true });
        } else {
          toast(error.message, { error: true });
        }
        throw error;
      })
      .finally(() => {
        this.saving = null;
        this.saveButton.disabled = false;
      });

    return this.saving;
  }

  applyErrors(errors) {
    this.errors = {};
    const general = [];

    for (const [path, messages] of Object.entries(errors)) {
      const match = path.match(/^prizes\.(\d+)\.(\w+)$/);
      const row = match && this.rows[Number(match[1])];
      if (row) {
        (this.errors[row.key] ??= {})[match[2]] = messages[0];
      } else {
        general.push(messages[0]);
      }
    }

    this.formError.hidden = general.length === 0;
    this.formError.innerHTML = general.length ? `${icon('alert')}<span>${general.map(escapeHtml).join(' ')}</span>` : '';
    this.render();
  }

  clearError(row, field) {
    if (!this.errors[row.key]?.[field]) return;
    delete this.errors[row.key][field];
    const fieldEl = this.rowEl(row)?.querySelector(`[data-field="${field}"]`);
    fieldEl?.classList.remove('field--invalid');
    fieldEl?.querySelector('.field__error')?.remove();
  }

  /* ---------- vykresľovanie ---------- */

  render() {
    this.rowsEl.innerHTML = this.rows.map((row) => this.rowHtml(row)).join('');
    this.addButton.disabled = this.rows.length >= this.config.limits.maxPrizes;
    this.renderSum();
  }

  renderRow(row) {
    const el = this.rowEl(row);
    const tpl = document.createElement('template');
    tpl.innerHTML = this.rowHtml(row).trim();
    el.replaceWith(tpl.content.firstElementChild);
  }

  rowHtml(row) {
    const errors = this.errors[row.key] ?? {};
    const err = (field) => (errors[field] ? `<span class="field__error">${escapeHtml(errors[field])}</span>` : '');
    const cls = (field, extra = '') => `field ${extra} ${errors[field] ? 'field--invalid' : ''}`;
    const isDiscount = row.type === 'discount';
    const { discountMin, discountMax } = this.config.limits;

    return `
      <div class="prize-row" role="row" data-key="${row.key}">
        <div class="${cls('emoji')}" data-field="emoji" role="cell">
          <button type="button" class="emoji-btn" data-action="emoji" aria-haspopup="dialog" aria-expanded="false"
                  aria-label="Emoji výhry: ${escapeHtml(row.emoji || 'nevybraté')}. Zmeniť">${row.emoji ? emojiHtml(row.emoji) : '＋'}</button>
          ${err('emoji')}
        </div>
        <div class="${cls('name')}" data-field="name" role="cell">
          <input type="text" name="name" value="${escapeHtml(row.name)}" maxlength="60" placeholder="napr. Zľava 3 €" aria-label="Názov výhry">
          ${err('name')}
        </div>
        <div class="${cls('type')}" data-field="type" role="cell">
          <select name="type" aria-label="Typ výhry">
            ${this.config.types.map((t) => `<option value="${t.value}" ${t.value === row.type ? 'selected' : ''}>${escapeHtml(t.label)}</option>`).join('')}
          </select>
          ${err('type')}
        </div>
        <div class="${cls('value', 'field--suffix')}" data-field="value" data-suffix="€" role="cell">
          <input type="number" name="value" inputmode="decimal" min="${discountMin}" max="${discountMax}" step="0.5"
                 value="${isDiscount ? escapeHtml(row.value) : ''}" placeholder="${isDiscount ? `${discountMin}–${discountMax}` : '—'}"
                 ${isDiscount ? '' : 'disabled'} aria-label="Hodnota zľavy v eurách">
          ${err('value')}
        </div>
        <div class="${cls('probability', 'field--suffix')}" data-field="probability" data-suffix="%" role="cell">
          <input type="number" name="probability" inputmode="decimal" min="0" max="100" step="0.01"
                 value="${escapeHtml(row.probability)}" aria-label="Šanca v percentách">
          ${err('probability')}
        </div>
        <button type="button" class="icon-btn" data-action="remove" aria-label="Odstrániť výhru ${escapeHtml(row.name)}"
                ${this.rows.length <= 1 ? 'disabled' : ''} role="cell">${icon('trash')}</button>
      </div>`;
  }

  renderSum() {
    const sum = this.sum();
    const valid = Math.abs(sum - 100) < 0.001;
    const box = this.sumBox;

    box.classList.toggle('sum-box--invalid', !valid);
    box.querySelector('[data-sum-icon] use').setAttribute('href', valid ? '#i-check' : '#i-alert');
    box.querySelector('[data-sum-value]').textContent = `${formatNumber(sum)} %`;
    box.querySelector('[data-sum-label]').textContent = valid
      ? 'Súčet pravdepodobností'
      : sum < 100 ? `Chýba ešte ${formatNumber(100 - sum)} %` : `Prekročené o ${formatNumber(sum - 100)} %`;

    const balance = box.querySelector('[data-action="balance"]');
    const target = this.balanceTarget();
    balance.hidden = !target;
    if (target) balance.textContent = `Dorovnať „${target.row.name || 'výhru'}“ na ${formatNumber(target.value)} %`;

    const scale = Math.max(sum, 100);
    const parts = this.rows.map((row, index) => ({
      row,
      share: toNumber(row.probability) ?? 0,
      color: row.type === 'none' ? '#c4c9d4' : BAR_COLORS[index % BAR_COLORS.length],
    }));

    box.querySelector('[data-sum-bar]').innerHTML = parts
      .filter((p) => p.share > 0)
      .map((p) => `<span style="width:${(p.share / scale) * 100}%;background:${p.color}" title="${escapeHtml(p.row.name)}: ${formatNumber(p.share)} %"></span>`)
      .join('');

    box.querySelector('[data-sum-legend]').innerHTML = parts
      .map((p) => `<span><i style="background:${p.color}"></i>${emojiHtml(p.row.emoji, 'emoji--xs')}${escapeHtml(p.row.name || '—')} · ${formatNumber(p.share)} %</span>`)
      .join('');

    this.renderStats();
  }

  /** Čo žreb stojí: podiel výherných žrebov a priemerná zľava na jeden žreb. */
  renderStats() {
    const share = (type) => this.rows
      .filter((r) => r.type === type)
      .reduce((acc, r) => acc + (toNumber(r.probability) ?? 0), 0);
    const avgDiscount = this.rows
      .filter((r) => r.type === 'discount')
      .reduce((acc, r) => acc + ((toNumber(r.probability) ?? 0) / 100) * (toNumber(r.value) ?? 0), 0);
    const winShare = share('discount') + share('gift');
    const giftShare = share('gift');
    const per100 = Math.round(avgDiscount * 100 * 100) / 100;

    this.root.querySelector('[data-stats]').innerHTML = `
      <div class="stat"><span>Výherné žreby</span><strong>${formatNumber(winShare)} %</strong><small>${formatNumber(100 - winShare)} % bez výhry</small></div>
      <div class="stat"><span>Priemerná zľava na žreb</span><strong>${escapeHtml(formatEur(avgDiscount))}</strong><small>${escapeHtml(formatEur(per100))} na 100 objednávok</small></div>
      <div class="stat"><span>Darčeky</span><strong>${formatNumber(giftShare)} %</strong><small>≈ ${formatNumber(giftShare)} darčekov na 100 objednávok</small></div>`;
  }
}
