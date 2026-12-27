import React from 'react';
import { action, extendObservable } from 'mobx';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import laterTab from '../shared/laterTab';
import { getJson, sendForJson } from '../shared/request';
import { Button, Card, EmptyState, Note, Page, SectionHeader } from '../shared/ui';
import PackDialog from './PackDialog';
import PickBox from './PickBox';
import PickStop from './PickStop';
import ScanField from './ScanField';
import { done, percentOf, scanned, toDo, unitsOf } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.picking';

/** One round: what lies where, what goes in which box, and the boxes that can go out. */
class PickRoundView extends React.Component {
  state = { round: null, error: null, busy: false, heard: null, packing: null };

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
      this.setState({ round, busy: false, packing: null });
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

  renderDone(products) {
    const settled = done(products);

    return settled.length > 0 && h('details', { className: styles.done }, h('summary', null, t('picked', { count: settled.length })), h('ul', { className: styles.stops }, settled.map(this.renderStop)));
  }

  renderStop = (product) => h(PickStop, { key: product.key, product, hasBoxes: this.hasBoxes, editable: this.isEditable, busy: this.state.busy, onPick: (units, noMore) => this.pick(product, units, noMore) });

  renderStops(products) {
    return h('section', { className: styles.stack, 'aria-label': t('to_pick') },
      this.isEditable && h(ScanField, { busy: this.state.busy, heard: this.state.heard, onScan: this.scan }),
      h('ul', { className: styles.stops }, toDo(products).map(this.renderStop)),
      this.renderDone(products));
  }

  renderBoxes({ orders }) {
    return h(Card, { as: 'section' },
      h(SectionHeader, { title: this.hasBoxes ? t('boxes') : t('order'), help: t('boxes_help') }),
      h('ul', { className: styles.list }, orders.map((order) => h(PickBox, { key: order.id, order, hasBoxes: this.hasBoxes, editable: this.isEditable, busy: this.state.busy, slipUrl: `${this.url}/packing-slips?order=${encodeURIComponent(order.id)}`, onPack: () => this.setState({ packing: order }), onLeave: () => this.leave(order) }))));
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

    return h(Page, null,
      h('header', { className: styles.head },
        h('h2', { className: styles.title }, t('progress', { picked: sum.picked, units: sum.units })),
        h('span', { className: styles.sub }, [round.picker, t('orders', { count: round.orders.length })].filter(Boolean).join(' · ')),
        h('progress', { className: styles.progress, max: 100, value: percentOf(sum), 'aria-label': t('progress', { picked: sum.picked, units: sum.units }) })),
      toDo(round.products).length > 0
        ? h('div', { className: styles.columns }, this.renderStops(round.products), this.renderBoxes(round))
        : h('div', { className: styles.stack }, h(Note, null, t('all_picked')), this.renderBoxes(round), this.renderDone(round.products)),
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
