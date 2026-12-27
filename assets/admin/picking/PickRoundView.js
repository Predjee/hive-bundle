import React from 'react';
import { action, extendObservable } from 'mobx';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import laterTab from '../shared/laterTab';
import { getJson, sendForJson } from '../shared/request';
import { Button, Card, ConsequenceDialog, EmptyState, Note, Page, SectionHeader } from '../shared/ui';
import PackDialog from './PackDialog';
import PickBox from './PickBox';
import PickStop from './PickStop';
import ScanField from './ScanField';
import Steps from './Steps';
import StopRow from './StopRow';
import { currentOf, done, percentOf, scanned, toDo, unitsOf } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.picking';

/** One round: what lies where, what goes in which box, and the boxes that can go out. */
class PickRoundView extends React.Component {
  state = { round: null, error: null, busy: false, heard: null, packing: null, leaving: null, chosen: null };

  constructor(props) {
    super(props);
    // The toolbar follows what is observable, not the state.
    extendObservable(this, { hasOrders: false });
    this.follow = action((round) => {
      this.hasOrders = round.orders.length > 0;
    });
  }

  componentDidMount() {
    getJson(this.url).then(this.show, (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));
  }

  componentWillUnmount() {
    this.gone = true;
  }

  get url() {
    return `/admin/api/hive/picking/${encodeURIComponent(this.props.router.attributes.id)}`;
  }

  get isEditable() {
    return this.props.router.route.options.editable === true;
  }

  show = (round) => {
    if (!this.gone) {
      this.follow(round);
      this.setState({ round, busy: false, packing: null, leaving: null });
    }
  };

  // One after the other: the next unit counts on from what the server knows.
  change = (method, path, body = undefined) => {
    this.setState({ busy: true });

    return sendForJson(method, this.url + path, body).then(this.show, (error) => {
      snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
      if (!this.gone) {
        this.setState({ busy: false });
      }
    });
  };

  pick = (product, units, noMore = false) => this.change('POST', '/picked', { product: product.key, units, noMore });

  scan = (code) => {
    const { product, refusal, box, units } = scanned(this.state.round.products, code);
    if (refusal === 'unknown') {
      this.setState({ heard: { isGood: false, text: t('scan.unknown', { code }) } });
    } else if (refusal === 'enough') {
      this.setState({ heard: { isGood: false, text: t('scan.enough', { product: product.label }) } });
    } else {
      this.setState({ heard: { isGood: true, text: this.hasBoxes ? t('scan.box', { product: product.label, box, picked: units, units: product.units }) : t('scan.good', { product: product.label, picked: units, units: product.units }) } });
      this.setState({ chosen: product.key });
      this.pick(product, units);
    }
  };

  get hasBoxes() {
    return this.state.round.orders.length > 1 || this.state.round.orders[0]?.box > 1;
  }

  pack = (order, { link, tell, label }) => {
    const tab = label ? laterTab() : null;

    return sendForJson('POST', `${this.url}/orders/${order.id}/packed`, { trackingUrl: link, tellCustomer: tell, label }).then((round) => {
      tab?.go(`${this.url}/labels/${order.id}`);
      this.packed(order, round);
    }, (error) => {
      tab?.close();
      throw error;
    });
  };

  packed(order, round) {
    this.show(round);
    snackbarStore.add({ type: 'success', text: order.pickedUp ? t('pack.ready', { order: order.reference }) : t('pack.sent', { order: order.reference }) }, 6000);
  }

  leave = (order) => this.change('DELETE', `/orders/${order.id}`);

  back = () => this.props.router.navigate(LIST_VIEW);

  renderRows(title, products, isOpen) {
    return products.length > 0 && h('details', { className: styles.done, open: isOpen }, h('summary', null, title), h('ul', { className: styles.list }, products.map((product) => h(StopRow, { key: product.key, product, editable: this.isEditable, busy: this.state.busy, onChoose: () => this.setState({ chosen: product.key }), onUndo: () => this.setState({ chosen: product.key }, () => this.pick(product, 0)) }))));
  }

  /** One product at a time; the rest is there to look ahead. */
  renderGoods({ products, orders }) {
    const waiting = toDo(products);
    const now = currentOf(waiting, this.state.chosen);

    return h('div', { className: styles.stack },
      h(PickStop, { key: now.key, product: now, position: products.length - waiting.length + 1, stops: products.length, hasBoxes: this.hasBoxes, editable: this.isEditable, busy: this.state.busy, onPick: (units, noMore) => this.pick(now, units, noMore) },
        this.isEditable && h(ScanField, { busy: this.state.busy, heard: this.state.heard, onScan: this.scan })),
      this.renderRows(t('next', { count: waiting.length - 1 }), waiting.filter((product) => product !== now), true),
      this.renderRows(t('picked', { count: products.length - waiting.length }), done(products), false),
      h('details', { className: styles.done, open: orders.some((order) => order.ended) }, h('summary', null, t('in_round', { count: orders.length })), this.renderBoxes(orders, false)));
  }

  renderBoxes(orders, isPacking) {
    return h('ul', { className: styles.list }, orders.map((order) => h(PickBox, { key: order.id, order, hasBoxes: this.hasBoxes, isPacking, editable: this.isEditable, busy: this.state.busy, slipUrl: `${this.url}/packing-slips?order=${encodeURIComponent(order.id)}`, onPack: () => this.setState({ packing: order }), onLeave: () => this.setState({ leaving: order }) })));
  }

  renderPacking({ orders, products }) {
    return h('div', { className: styles.stack },
      h(Card, { as: 'section' }, h(SectionHeader, { title: this.hasBoxes ? t('boxes') : t('order'), help: t('boxes_help') }), this.renderBoxes(orders, true)),
      this.renderRows(t('picked', { count: products.length }), done(products), false));
  }

  renderLeaving(order) {
    return h(ConsequenceDialog, { open: true, title: t('leave.title', { order: order.customer ?? order.reference }), consequences: [t('leave.goods'), order.ended ? t('leave.ended') : t('leave.later')], action: t('leave.confirm'), cancelText: t('pack.cancel'), errorText: t('pack.failed'), onConfirm: () => this.leave(order), onCancel: () => this.setState({ leaving: null }) });
  }

  render() {
    const { round, error, packing } = this.state;
    if (error !== null) {
      return h(Page, null, h(Note, { tone: 'attention' }, error));
    }
    if (round === null) {
      return h(Loader);
    }
    if (round.orders.length === 0) {
      return h(Page, null, h(EmptyState, { allClear: true, title: t('finished'), text: t('finished_text'), action: h(Button, { variant: 'primary', onClick: this.back }, t('back')) }));
    }
    const sum = unitsOf(round.products);
    const isPicking = toDo(round.products).length > 0;

    return h(Page, null,
      h('header', { className: styles.head },
        h(Steps, { at: isPicking ? 'get' : 'pack' }),
        h('progress', { className: styles.progress, max: 100, value: percentOf(sum), 'aria-label': t('progress', { picked: sum.picked, units: sum.units }) }),
        h('span', { className: styles.sub }, [t('progress', { picked: sum.picked, units: sum.units }), t('orders', { count: round.orders.length }), round.picker].filter(Boolean).join(' · '))),
      isPicking ? this.renderGoods(round) : this.renderPacking(round),
      this.state.leaving && this.renderLeaving(this.state.leaving),
      packing && h(PackDialog, { order: packing, onConfirm: (answers) => this.pack(packing, answers), onCancel: () => this.setState({ packing: null }) }));
  }
}

export default withHelp(PickRoundView, function () {
  const print = (path) => () => window.open(this.url + path, '_blank', 'noopener');

  return {
    backButton: { onClick: this.back },
    items: [
      { type: 'button', label: t('print_list'), icon: 'su-list-ol', disabled: !this.hasOrders, onClick: print('/list') },
      { type: 'button', label: t('print_slips'), icon: 'su-document', disabled: !this.hasOrders, onClick: print('/packing-slips') },
    ],
  };
});
