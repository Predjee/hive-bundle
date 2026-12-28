import React from 'react';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { interfaceLocale } from '../shared/interfaceLocale';
import { shortMoment } from '../shared/moments';
import { getJson, sendForJson } from '../shared/request';
import { Badge, Button, Card, EmptyState, ListFrame, Note, SectionHeader } from '../shared/ui';
import { firstRound, percentOf } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.${key}`, parameters);

const URL = '/admin/api/hive/picking';

const ROUND_VIEW = 'yiggle_hive.picking.round';

/** What waits to be picked, and the rounds that are going on. */
class PickingView extends React.Component {
  state = { data: null, chosen: [], busy: false, error: null };

  componentDidMount() {
    this.load();
    window.addEventListener('focus', this.load);
  }

  componentWillUnmount() {
    this.gone = true;
    window.removeEventListener('focus', this.load);
  }

  load = () => getJson(URL).then((data) => {
    if (!this.gone) {
      const ids = data.waiting.map((order) => order.id);
      this.setState((before) => ({ data, error: null, chosen: before.data === null ? firstRound(data.waiting, data.perRound) : before.chosen.filter((id) => ids.includes(id)) }));
    }
  }, (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));

  open = (id) => this.props.router.navigate(ROUND_VIEW, { id });

  start = () => {
    this.setState({ busy: true });
    sendForJson('POST', URL, { orders: this.state.chosen }).then(({ id }) => this.open(id), (error) => {
      snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
      this.setState({ busy: false });
      this.load();
    });
  };

  toggle = (id) => this.setState(({ chosen }) => ({ chosen: chosen.includes(id) ? chosen.filter((one) => one !== id) : [...chosen, id] }));

  toggleAll = () => this.setState(({ data, chosen }) => ({ chosen: chosen.length === data.waiting.length ? [] : data.waiting.map((order) => order.id) }));

  renderRound = (round) => h('li', { key: round.id, className: styles.round },
    h('div', { className: styles.what },
      h('strong', null, round.picker ?? t('somebody')),
      h('span', { className: styles.sub }, [shortMoment(round.startedAt, interfaceLocale()), t('orders', { count: round.orders }), t('progress', { picked: round.picked, units: round.units })].join(' · ')),
      h('progress', { className: styles.progress, max: 100, value: percentOf(round), 'aria-label': t('progress', { picked: round.picked, units: round.units }) })),
    h(Button, { variant: 'primary', onClick: () => this.open(round.id) }, t(this.isEditable ? 'go_on' : 'look')));

  renderOrder = (order) => h('li', { key: order.id },
    h('label', { className: styles.order },
      this.isEditable && h('input', { type: 'checkbox', checked: this.state.chosen.includes(order.id), onChange: () => this.toggle(order.id) }),
      h('span', { className: styles.what },
        h('strong', null, order.customer ?? order.reference),
        h('span', { className: styles.sub }, [order.reference, shortMoment(order.placedAt, interfaceLocale()), order.method].filter(Boolean).join(' · ')),
        h('span', { className: styles.goods }, order.goods.join(', ')),
        order.short && h('span', null, h(Badge, { tone: 'warning' }, t('short_before'))))));

  get isEditable() {
    return this.props.router.route.options.editable === true;
  }

  renderWaiting({ waiting }) {
    const { chosen, busy } = this.state;

    return h(Card, null,
      h(SectionHeader, { title: t('waiting', { count: waiting.length }), help: this.isEditable ? t('waiting_help') : null }),
      this.isEditable && h('div', { className: styles.bar },
        h('label', { className: styles.all }, h('input', { type: 'checkbox', checked: chosen.length === waiting.length, onChange: this.toggleAll }), t('all')),
        h(Button, { variant: 'primary', icon: 'bag', loading: busy, disabled: busy || chosen.length === 0, onClick: this.start }, t('start', { count: chosen.length }))),
      h('ul', { className: styles.list }, waiting.map(this.renderOrder)));
  }

  render() {
    const { data, error } = this.state;
    if (error !== null) {
      return h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }
    if (data === null) {
      return h(Loader);
    }

    return h(ListFrame, null, h('div', { className: styles.stack },
      data.silent.map((name) => h(Note, { key: name, tone: 'attention' }, t('silent', { name }))),
      data.rounds.length > 0 && h(Card, null, h(SectionHeader, { title: t('rounds') }), h('ul', { className: styles.list }, data.rounds.map(this.renderRound))),
      data.waiting.length > 0
        ? this.renderWaiting(data)
        : h(EmptyState, data.hasSources ? { allClear: true, title: t('nothing'), text: t('nothing_text') } : { title: t('no_source'), text: t('no_source_text') })));
  }
}

export default withHelp(PickingView, function () {
  return { items: [{ type: 'button', label: t('refresh'), icon: 'su-sync', onClick: this.load }] };
});
