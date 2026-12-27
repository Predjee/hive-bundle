import { Controller } from '@hotwired/stimulus';
import { numberFrom, pathOf, resultOf, rounded } from './calculation.js';

const EVENTS = ['input', 'change', 'hive-repeatable:change', 'yiggle--hive-bundle--condition:change'];

// Works a result out while the visitor types; the server does it again and keeps its own.
export default class extends Controller {
  static values = { sum: Object };

  connect() {
    this.form = this.element.closest('form');
    this.refresh = this.refresh.bind(this);
    EVENTS.forEach((event) => this.form?.addEventListener(event, this.refresh));
    this.refresh();
  }

  disconnect() {
    EVENTS.forEach((event) => this.form?.removeEventListener(event, this.refresh));
  }

  refresh() {
    const { steps, decimals, unit } = this.sumValue;
    const exact = resultOf(steps ?? [], (name) => this.numberOf(name));
    const result = exact === null ? null : rounded(exact, decimals);
    const text = result === null ? '–' : `${new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: decimals }).format(result)} ${unit}`.trim();
    const value = result === null ? '' : String(result);
    if (this.element.textContent !== text) {
      this.element.textContent = text;
    }

    const row = this.element.closest('[data-hive-condition-name]');
    if (row) {
      row.dataset.hiveConditionValue = JSON.stringify(result);
    }
    if ((this.element.dataset.value ?? '') !== value) {
      this.element.dataset.value = value;
      this.element.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  // First the questions of the own row, then those of the page, then what earlier steps answered.
  numberOf(name) {
    const [field, column] = name.split('.');
    const own = pathOf(this.element.name);
    const inputs = Array.from(this.form?.elements ?? [], (input) => ({ input, path: pathOf(input.name) }));
    const inRow = own.length > 2 ? inputs.filter(({ path }) => path.length > 3 && path[3] === field && path.slice(0, 3).every((part, at) => part === own[at])) : [];
    const found = inRow.length > 0 ? inRow : inputs.filter(({ path }) => path[1] === field);
    if (found.length === 0) {
      return this.sumValue.known?.[name] ?? 0;
    }

    const rows = inRow.length === 0 && found.some(({ path }) => path.length > 3);
    if (rows && column === undefined) {
      return found[0].input.closest('[data-hive-condition-name][hidden]') ? 0 : new Set(found.map(({ path }) => path[2])).size;
    }

    return found.filter(({ path }) => !rows || path[3] === column).reduce((sum, { input }) => sum + this.valueOf(input), 0);
  }

  valueOf(input) {
    if (input.dataset.hiveConditionDisabled || input.closest('[data-hive-condition-name][hidden]')) {
      return 0;
    }
    if (input.tagName === 'OUTPUT') {
      return numberFrom(input.dataset.value);
    }
    if (input.tagName === 'SELECT') {
      return Array.from(input.selectedOptions).reduce((sum, option) => sum + numberFrom(option.value), 0);
    }

    return ['checkbox', 'radio'].includes(input.type) && !input.checked ? 0 : numberFrom(input.value);
  }
}
