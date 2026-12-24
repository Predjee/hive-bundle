import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ConsequenceDialog } from '../../shared/ui';
import { Workspace, WorkspacePane, WorkspaceRows, WorkspaceSelection, nextAfterRemoval } from '../../shared/workspace';
import DiscountDetail from './DiscountDetail';
import DiscountList from './DiscountList';
import DiscountRow from './DiscountRow';
import DiscountStore from './DiscountStore';
import { removeDiscount } from './discountRequests';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.discount_codes.${key}`, parameters);

/** Every code and series beside the chosen one; the chosen one is the `discount` attribute. */
class DiscountsView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { deleteOpen: false });
    this.store = new DiscountStore();
    this.selection = new WorkspaceSelection(props.router, 'discount', 'hive-discounts');
    this.set = action((values) => Object.assign(this, values));
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  get options() {
    return this.props.router.route.options;
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  add = () => this.props.router.navigate(this.options.kindView);

  edit = () => this.props.router.navigate(this.options.openView, { id: this.selection.selectedId });

  handleDelete = () => {
    const id = this.selection.selectedId;
    const next = nextAfterRemoval(this.store.rows.map((row) => row.id), id);

    return removeDiscount(id).then(() => {
      this.set({ deleteOpen: false });
      this.selection.select(next);
      this.store.load(1);
    });
  };

  renderRows(hasPane) {
    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      renderRow: (row, rowProps) => h(DiscountRow, { ...rowProps, key: row.id, row }),
    });
  }

  renderPane(hasRows) {
    const id = this.selection.selectedId;

    return h(WorkspacePane, { selection: this.selection, label: this.selectedRow?.name ?? t('pane'), hint: t('pick_one'), hasRows },
      id ? h(DiscountDetail, { key: id, row: this.selectedRow, editable: this.options.editable === true, onEdit: this.edit, onDelete: () => this.set({ deleteOpen: true }) }) : null);
  }

  render() {
    const hasRows = this.store.rows.length > 0;
    const editable = this.options.editable === true;

    return h(React.Fragment, null,
      h(Workspace, {
        selection: this.selection,
        screen: 'discounts',
        hasRows,
        list: h(DiscountList, { store: this.store, onAdd: editable ? this.add : null }, this.renderRows(this.selection.showsPane(hasRows))),
        pane: this.renderPane(hasRows),
      }),
      h(ConsequenceDialog, {
        open: this.deleteOpen,
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow?.name ?? '' })],
        irreversibleText: t('delete.irreversible'),
        action: t('delete.confirm'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ deleteOpen: false }),
      }));
  }
}

export default withHelp(observer(DiscountsView), function () {
  return {
    items: this.options.editable === true ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
