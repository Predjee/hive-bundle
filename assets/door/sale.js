import { locale, t } from './page.js';
import { Component, h } from './vendor/preact.js';
import { get, send } from './request.js';
import { Button, Choices, Field, Note, Select, Sheet, Tick } from './ui.js';
import { hoursText, moneyText, priceAt } from './when.js';

const WAYS = ['cash', 'card', 'free'];

const withLeft = (name, left) => (left === null ? name : `${name} – ${t('sales.left', { left })}`);

const itemOf = (one, label) => ({ value: one.id, label: withLeft(label, one.left), disabled: one.left === 0 });

// The event itself has no part; a part with times of its own has its own list.
const EVENT = '';

const partsOf = (till) => [...new Set(till.times.map((one) => one.part ?? EVENT))];

const timesAt = (till, part) => till.times.filter((one) => (one.part ?? EVENT) === part);

/** Tickets for who comes without. The money goes in the cash box or through a machine of the organiser; this counts it. */
export class Sale extends Component {
  state = { till: null, kind: null, times: {}, quantity: 1, paidWith: 'cash', letsIn: true, busy: false, error: null, sold: null };

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
  }

  load = () => get(`${this.props.url}/sales`).then((till) => !this.gone && this.setState(({ kind, times }) => ({
    till,
    // What they stand in front of, before anything else.
    kind: kind ?? (till.kinds.find((one) => one.left !== 0 && this.props.opens(one.id)) ?? till.kinds.find((one) => one.left !== 0))?.id ?? null,
    times: Object.fromEntries(partsOf(till).map((part) => [part, (timesAt(till, part).find((one) => one.id === times[part]) ?? timesAt(till, part).find((one) => one.left !== 0))?.id ?? null])),
  })), this.fail);

  fail = (error) => !this.gone && this.setState({ busy: false, error: error.status !== undefined && error.message ? error.message : t('door.needs_connection') });

  money = (minor) => moneyText(minor, this.state.till.currency, locale);

  get minor() {
    const { till, kind, times, quantity, paidWith } = this.state;

    return paidWith === 'free' ? 0 : priceAt(till.kinds.find((one) => one.id === kind), till.times.find((one) => one.id === times[EVENT])) * quantity;
  }

  /** Of what this ticket opens. */
  get parts() {
    const { till, kind } = this.state;
    const opened = till.kinds.find((one) => one.id === kind)?.parts ?? [];

    return partsOf(till).filter((part) => part === EVENT || opened.includes(part));
  }

  sell = () => {
    const { kind, times, quantity, paidWith, letsIn } = this.state;
    this.setState({ busy: true, error: null });
    send('POST', `${this.props.url}/sales`, { kind, times: this.parts.map((part) => times[part]).filter(Boolean), quantity, paidWith }).then((sold) => {
      this.props.onSold(sold.tickets, letsIn);
      if (!this.gone) {
        this.setState({ busy: false, sold });
        this.load();
      }
    }, this.fail);
  };

  takeBack = () => send('DELETE', `${this.props.url}/sales/${this.state.sold.sale}`).then(() => {
    this.next();
    this.load();
  }, this.fail);

  next = () => this.setState({ sold: null, quantity: 1, error: null });

  renderTime(part) {
    const { till, times } = this.state;
    const those = timesAt(till, part);
    const id = `door-slot${part === EVENT ? '' : `-${part}`}`;

    return h(Field, { key: id, id, label: those[0].partName ?? t('sales.time') }, h(Select, { id, value: times[part], items: those.map((one) => itemOf(one, [hoursText(one, locale, t('time.all_day')), one.surchargeMinor > 0 && `+ ${this.money(one.surchargeMinor)}`].filter(Boolean).join(' '))), onChange: (value) => this.setState({ times: { ...times, [part]: value } }) }));
  }

  renderForm({ till, kind, quantity, paidWith, letsIn, busy }) {
    return [
      h(Field, { id: 'door-kind', label: t('sales.kind') }, h(Select, { id: 'door-kind', value: kind, items: till.kinds.map((one) => itemOf(one, `${one.name} (${this.money(one.priceMinor)})`)), onChange: (value) => this.setState({ kind: value }) })),
      ...this.parts.map((part) => this.renderTime(part)),
      h(Field, { id: 'door-quantity', label: t('sales.quantity') }, h('input', { id: 'door-quantity', type: 'number', min: 1, max: 50, inputmode: 'numeric', value: quantity || '', onInput: ({ target }) => this.setState({ quantity: Number.parseInt(target.value, 10) || 0 }) })),
      h(Choices, { name: 'door-paid', legend: t('sales.paid_with'), value: paidWith, onChange: (value) => this.setState({ paidWith: value }), choices: WAYS.map((value) => ({ value, label: t(`sales.${value}`) })) }),
      paidWith === 'card' && h('p', { class: 'sub' }, t('sales.card_text')),
      this.props.opens(kind) && h(Tick, { id: 'door-let-in', label: t('sales.let_in'), checked: letsIn, onChange: (value) => this.setState({ letsIn: value }) }),
      h('p', { class: 'sub' }, t('sales.today', { cash: this.money(till.today.cash.minor), card: this.money(till.today.card.minor), count: Object.values(till.today).reduce((sum, way) => sum + way.tickets, 0) })),
      h('div', { class: 'presses end' },
        h(Button, { onClick: this.props.onClose }, t('sales.cancel')),
        h(Button, { tone: 'primary', disabled: busy || kind === null || quantity < 1, onClick: this.sell }, t('sales.confirm', { amount: this.money(this.minor) }))),
    ];
  }

  renderSold({ sold }) {
    return [
      h('p', { class: 'name', role: 'status' }, t('sales.done', { count: sold.tickets.length })),
      h('img', { class: 'code', src: sold.picture, alt: '' }),
      h('p', null, t('sales.keep')),
      h('p', { class: 'presses' },
        h('a', { class: 'button small', href: sold.page, target: '_blank', rel: 'noopener' }, t('sales.open_page')),
        h(Button, { small: true, onClick: this.takeBack }, t('sales.take_back'))),
      h('div', { class: 'presses end' },
        h(Button, { onClick: this.props.onClose }, t('sales.cancel')),
        h(Button, { tone: 'primary', onClick: this.next }, t('sales.next'))),
    ];
  }

  render({ onClose }, state) {
    return h(Sheet, { title: t('sales.title'), onClose },
      state.error !== null && h(Note, null, state.error),
      state.sold !== null ? this.renderSold(state) : state.till !== null ? this.renderForm(state) : h('div', { class: 'presses end' }, h(Button, { onClick: onClose }, t('sales.cancel'))));
  }
}
