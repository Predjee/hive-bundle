import React from 'react';
import { observer } from 'mobx-react';
import { action, extendObservable } from 'mobx';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import laterTab from '../../shared/laterTab';
import openSignedPage from '../../shared/openSignedPage';
import { sendForJson } from '../../shared/request';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { StatusBadge } from '../../shared/ui';
import { RowMarks, WorkStoppedNote, Workspace, WorkspaceEmpty, WorkspaceList, WorkspacePane, WorkspaceRow, WorkspaceRows, WorkspaceSelection, emptyStateOf } from '../../shared/workspace';
import { PART } from '../../shared/workspace/rowMarksState';
import SubmissionDetail from '../../submission/SubmissionDetail';
import { shortMoment as moment } from '../../shared/moments';
import { EMPTY_CHIPS, labelsUrl, rowBadge, rowSummary } from './orderListState';
import OrderBatchDialog from './OrderBatchDialog';
import OrderStore from './OrderStore';
import ShopStart from './ShopStart';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.${key}`, parameters);

function emptyOf(store, onOpen) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: false });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return store.start.length > 0 ? h(ShopStart, { steps: store.start, productsUrl: store.productsUrl, onOpen }) : h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next') });
  }
  const message = store.trimmedSearch !== '' || !EMPTY_CHIPS.includes(store.chip) ? t('empty_search', { search: store.trimmedSearch }) : t(`empty_chip.${store.chip}`);

  return h(WorkspaceEmpty, { message, action: { label: t('show_all'), onClick: store.showAll } });
}

// A shipping service takes about a second per label, so a part with labels is a small one.
const LABELS_PART = 10;

const slipsOf = (ids) => `/admin/api/hive/shop/packing-slips?ids=${ids.slice(0, PART).map(encodeURIComponent).join(',')}`;

function OrderRow({ row, optionId, active, check, locale, onSelect }) {
  const badge = rowBadge(row);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    check,
    onSelect,
    title: row.customer ?? row.reference,
    sub: rowSummary(row),
    detail: h('time', { dateTime: row.placedAt }, moment(row.placedAt, locale)),
    amount: row.amount,
    badge: h(StatusBadge, badge),
  });
}

/** Every order of the shop beside the chosen one, which is the `order` attribute. */
class OrdersView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { handOverOpen: false });
    this.set = action((values) => Object.assign(this, values));
    this.marks = new RowMarks();
    this.store = new OrderStore();
    this.selection = new WorkspaceSelection(props.router, 'order', 'hive-orders');
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  handOver = (tellCustomer, labels) => {
    const orders = this.marks.ids;
    const tab = labels ? laterTab() : null;

    return this.marks.run((ids) => sendForJson('POST', '/admin/api/hive/shop/order-batches/handed-over', { ids, tellCustomer, labels }), labels ? LABELS_PART : PART).then((result) => {
      this.handedOver(result);
      if (result.done > 0) {
        tab?.go(labelsUrl(orders.slice(0, PART)));
      } else {
        tab?.close();
      }
    }, (error) => {
      tab?.close();
      throw error;
    });
  };

  handedOver(result) {
    snackbarStore.add({ type: result.refused > 0 ? 'warning' : 'success', text: result.message }, 8000);
    this.set({ handOverOpen: false });
    this.selection.select(null);
    this.store.load(1);
  }

  orderForCustomer = () => {
    if (this.store.checkout === null) {
      snackbarStore.add({ type: 'warning', text: t('no_checkout') }, 6000);
      return;
    }
    openSignedPage(`/admin/api/hive/forms/${encodeURIComponent(this.store.checkout)}/entry-link`);
  };

  open = (step) => this.props.router.navigate(step.view, step.attributes);

  get batch() {
    const isEditable = this.props.router.route.options.editable === true;

    return {
      marks: this.marks,
      actions: [
        { key: 'slips', icon: 'list', label: t('batch.slips'), href: slipsOf },
        ...(isEditable ? [{ key: 'hand_over', icon: 'truck', label: t('batch.action'), onClick: () => this.set({ handOverOpen: true }) }] : []),
      ],
    };
  }

  renderRows(hasPane) {
    const locale = interfaceLocale();

    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      marks: this.marks,
      renderRow: (row, rowProps) => h(OrderRow, { ...rowProps, key: row.id, row, locale }),
    });
  }

  render() {
    const { store, selection } = this;
    const hasRows = store.rows.length > 0;
    const id = selection.selectedId;
    const row = store.rows.find((one) => one.id === id);

    return h(React.Fragment, null, h(WorkStoppedNote), h(Workspace, {
      selection,
      screen: 'orders',
      hasRows,
      list: h(WorkspaceList, {
        store,
        label: t('list'),
        search: { id: 'hive-orders-search', label: t('search'), placeholder: t('search_placeholder') },
        chipsLabel: t('chips'),
        empty: emptyOf(store, this.open),
        batch: this.batch,
      }, this.renderRows(selection.showsPane(hasRows))),
      pane: h(WorkspacePane, { selection, label: row?.customer ?? t('pane'), hint: t('pick_one'), hasRows },
        id ? h(SubmissionDetail, { key: id, id, name: row?.customer ?? '', editable: this.props.router.route.options.editable === true, deletable: false, onChanged: () => store.load(1) }) : null),
    }), h(OrderBatchDialog, { open: this.handOverOpen, count: this.marks.ids.length, makesLabels: store.makesLabels, onConfirm: this.handOver, onCancel: () => this.set({ handOverOpen: false }) }));
  }
}

export default withHelp(observer(OrdersView), function () {
  return {
    items: this.props.router.route.options.editable === true
      ? [{ type: 'button', label: t('new'), icon: 'su-plus-circle', onClick: this.orderForCustomer }]
      : [],
  };
});
