import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { StatusBadge } from '../../shared/ui';
import { Workspace, WorkspaceEmpty, WorkspaceList, WorkspacePane, WorkspaceRow, WorkspaceRows, WorkspaceSelection, emptyStateOf } from '../../shared/workspace';
import SubmissionDetail from '../../submission/SubmissionDetail';
import { EMPTY_CHIPS, moment, rowBadge, rowSummary } from './orderListState';
import OrderStore from './OrderStore';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.${key}`, parameters);

function emptyOf(store) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: false });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next') });
  }
  const message = store.trimmedSearch !== '' || !EMPTY_CHIPS.includes(store.chip) ? t('empty_search', { search: store.trimmedSearch }) : t(`empty_chip.${store.chip}`);

  return h(WorkspaceEmpty, { message, action: { label: t('show_all'), onClick: store.showAll } });
}

function OrderRow({ row, optionId, active, locale, onSelect }) {
  const badge = rowBadge(row);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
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

  renderRows(hasPane) {
    const locale = interfaceLocale();

    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      renderRow: (row, rowProps) => h(OrderRow, { ...rowProps, key: row.id, row, locale }),
    });
  }

  render() {
    const { store, selection } = this;
    const hasRows = store.rows.length > 0;
    const id = selection.selectedId;
    const row = store.rows.find((one) => one.id === id);

    return h(Workspace, {
      selection,
      screen: 'orders',
      hasRows,
      list: h(WorkspaceList, {
        store,
        label: t('list'),
        search: { id: 'hive-orders-search', label: t('search'), placeholder: t('search_placeholder') },
        chipsLabel: t('chips'),
        empty: emptyOf(store),
      }, this.renderRows(selection.showsPane(hasRows))),
      pane: h(WorkspacePane, { selection, label: row?.customer ?? t('pane'), hint: t('pick_one'), hasRows },
        id ? h(SubmissionDetail, { key: id, id, name: row?.customer ?? '', editable: this.props.router.route.options.editable === true, deletable: false, onChanged: () => store.load(1) }) : null),
    });
  }
}

export default withHelp(observer(OrdersView), () => ({ items: [] }));
