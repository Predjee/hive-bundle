import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { getJson, sendForJson, sendJson } from '../shared/request';
import { Button, Dialog, FieldLabel, formatMoney, Hint, Note, PillChoices, Select, SwitchRow, TextInput } from '../shared/ui';
import { priceAt } from './event/timesModel';
import { hoursOf } from './event/hours';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.sales.${key}`, parameters);

const WAYS = { cash: 'yiggle_hive.tickets.sales.cash', card: 'yiggle_hive.tickets.sales.card', free: 'yiggle_hive.tickets.sales.free' };

const withLeft = (name, left) => (left === null ? name : `${name} – ${t('left', { left })}`);

/** Tickets for who comes without. The money goes in the cash box or through a machine of the organiser; this counts it. */
export default class DoorSale extends React.Component {
  state = { till: null, kind: null, time: null, quantity: 1, paidWith: 'cash', letsIn: this.props.letsIn === true, busy: false, error: null, sold: null };

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
  }

  load = () => getJson(`${this.props.url}/sales`).then((till) => !this.gone && this.setState(({ kind, time }) => ({
    till,
    // What they stand in front of, before anything else.
    kind: kind ?? (till.kinds.find((one) => one.left !== 0 && this.props.opens(one.id)) ?? till.kinds.find((one) => one.left !== 0))?.id ?? null,
    time: till.times.some((one) => one.id === time) ? time : till.times.find((one) => one.left !== 0)?.id ?? null,
  })), this.fail);

  fail = (error) => !this.gone && this.setState({ busy: false, error: error.message || translate('yiggle_hive.tickets.door.needs_connection') });

  money = (minor) => formatMoney(minor, this.state.till.currency, interfaceLocale());

  get minor() {
    const { till, kind, time, quantity, paidWith } = this.state;

    return paidWith === 'free' ? 0 : priceAt(till.kinds.find((one) => one.id === kind), till.times.find((one) => one.id === time)) * quantity;
  }

  sell = () => {
    const { kind, time, quantity, paidWith, letsIn } = this.state;
    this.setState({ busy: true, error: null });
    sendForJson('POST', `${this.props.url}/sales`, { kind, time, quantity, paidWith }).then((sold) => {
      this.props.onSold(sold.tickets, letsIn);
      if (!this.gone) {
        this.setState({ busy: false, sold });
        this.load();
      }
    }, this.fail);
  };

  takeBack = () => sendJson('DELETE', `${this.props.url}/sales/${this.state.sold.sale}`).then((response) => {
    if (response.ok) {
      this.next();
      this.load();
    } else {
      this.fail({});
    }
  }, this.fail);

  next = () => this.setState({ sold: null, quantity: 1, error: null });

  renderForm() {
    const { till, kind, time, quantity, paidWith, letsIn } = this.state;

    return h('div', { className: styles.stack },
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-sale-kind' }, t('kind')),
        h(Select, { id: 'hive-sale-kind', value: kind, items: till.kinds.map((one) => ({ value: one.id, label: withLeft(`${one.name} (${this.money(one.priceMinor)})`, one.left), disabled: one.left === 0 })), onChange: (value) => this.setState({ kind: value }) })),
      till.times.length > 0 && h('div', null,
        h(FieldLabel, { htmlFor: 'hive-sale-time' }, t('time')),
        h(Select, { id: 'hive-sale-time', value: time, items: till.times.map((one) => ({ value: one.id, label: withLeft([hoursOf(one), one.surchargeMinor > 0 && `+ ${this.money(one.surchargeMinor)}`].filter(Boolean).join(' '), one.left), disabled: one.left === 0 })), onChange: (value) => this.setState({ time: value }) })),
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-sale-quantity' }, t('quantity')),
        h(TextInput, { id: 'hive-sale-quantity', type: 'number', min: 1, max: 50, inputMode: 'numeric', value: quantity || '', onChange: ({ target }) => this.setState({ quantity: Number.parseInt(target.value, 10) || 0 }) })),
      h('div', null,
        h(PillChoices, { name: 'hive-sale-paid', legend: t('paid_with'), value: paidWith, onChange: (value) => this.setState({ paidWith: value }), choices: Object.entries(WAYS).map(([value, label]) => ({ value, label: translate(label) })) }),
        paidWith === 'card' && h(Hint, null, t('card_text'))),
      this.props.letsIn && this.props.opens(kind) && h(SwitchRow, { id: 'hive-sale-in', label: t('let_in'), checked: letsIn, onChange: (value) => this.setState({ letsIn: value }) }),
      h('p', { className: styles.sub }, t('today', { cash: this.money(till.today.cash.minor), card: this.money(till.today.card.minor), count: Object.values(till.today).reduce((sum, way) => sum + way.tickets, 0) })));
  }

  renderSold({ tickets, picture, page }) {
    return h('div', { className: styles.stack, role: 'status' },
      h('p', { className: styles.total }, t('done', { count: tickets.length })),
      h('img', { className: styles.code, src: picture, alt: '' }),
      h('p', null, t('keep')),
      h('p', { className: styles.presses },
        h(Button, { small: true, href: page, target: '_blank', rel: 'noopener' }, t('open_page')),
        h(Button, { small: true, variant: 'ghost', onClick: this.takeBack }, t('take_back'))));
  }

  render() {
    const { till, kind, quantity, busy, error, sold } = this.state;

    return h(Dialog, {
      open: true,
      title: t('title'),
      cancelText: t('cancel'),
      confirmText: sold !== null ? t('next') : till === null ? '' : t('confirm', { amount: this.money(this.minor) }),
      confirmDisabled: sold === null && (kind === null || quantity < 1),
      confirmLoading: busy,
      describedByContent: false,
      onCancel: this.props.onClose,
      onConfirm: sold === null ? this.sell : this.next,
    },
    error !== null && h(Note, { tone: 'attention' }, error),
    sold !== null ? this.renderSold(sold) : till !== null && this.renderForm());
  }
}
