import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ConsequenceDialog } from '../../shared/ui';
import { Workspace, WorkspacePane, WorkspaceRows, WorkspaceSelection, nextAfterRemoval } from '../../shared/workspace';
import { countQuery, encodeScope } from '../bulk/bulkScope';
import { exportUrl } from '../transfer/transferModel';
import ProductDetail from './ProductDetail';
import ProductList from './ProductList';
import ProductRow from './ProductRow';
import ProductStore from './ProductStore';
import { removeProduct } from './productListRequests';
import { scopeOf } from './productListState';
import productsToolbar from './productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.product.${key}`, parameters);

/** The products of one content language beside the chosen one; the chosen one is the `product` attribute. */
class ProductsView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { deleteOpen: false });
    this.store = new ProductStore(this.locale);
    this.selection = new WorkspaceSelection(props.router, 'product', 'hive-products');
    this.set = action((values) => Object.assign(this, values));
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
    this.store.loadGroups();
  }

  componentDidUpdate() {
    if (this.store.locale !== this.locale) {
      this.store.locale = this.locale;
      this.store.load(1);
      this.store.loadGroups();
    }
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  get options() {
    return this.props.router.route.options;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  get scope() {
    return scopeOf({ chip: this.store.chip, filters: this.store.filters, search: this.store.trimmedSearch });
  }

  navigate = (view, attributes = {}) => this.props.router.navigate(view, { locale: this.locale, ...attributes });

  add = () => this.navigate(this.options.addView);

  edit = () => this.navigate(this.options.editView, { id: this.selection.selectedId });

  changeMany = () => this.navigate(this.options.bulkEditView, { scope: encodeScope(this.scope) });

  importMany = () => this.navigate(this.options.importView);

  exportShown = () => window.location.assign(exportUrl(countQuery(this.scope, this.locale)));

  changeLocale = (locale) => this.props.router.navigate(this.props.router.route.name, { locale });

  handleDelete = () => {
    const id = this.selection.selectedId;
    const next = nextAfterRemoval(this.store.rows.map((row) => row.id), id);

    return removeProduct(id).then(() => {
      this.set({ deleteOpen: false });
      this.selection.select(next);
      this.store.load(1);
    });
  };

  renderPane(hasRows) {
    const id = this.selection.selectedId;

    return h(WorkspacePane, { selection: this.selection, label: this.selectedRow?.name || t('pane'), hint: t('pick_one'), hasRows },
      id ? h(ProductDetail, { key: id, row: this.selectedRow, deletable: this.options.deletable === true, onEdit: this.edit, onDelete: () => this.set({ deleteOpen: true }) }) : null);
  }

  render() {
    const hasRows = this.store.rows.length > 0;

    return h(React.Fragment, null,
      h(Workspace, {
        selection: this.selection,
        screen: 'products',
        hasRows,
        list: h(ProductList, { store: this.store, onAdd: this.options.addView ? this.add : null }, h(WorkspaceRows, {
          selection: this.selection,
          rows: this.store.rows,
          label: t('products'),
          loading: this.store.loading,
          hasPane: this.selection.showsPane(hasRows),
          renderRow: (row, rowProps) => h(ProductRow, { ...rowProps, key: row.id, row }),
        })),
        pane: this.renderPane(hasRows),
      }),
      h(ConsequenceDialog, {
        open: this.deleteOpen,
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow?.name || t('no_name') })],
        irreversibleText: t('delete.irreversible'),
        action: t('delete.confirm'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ deleteOpen: false }),
      }));
  }
}

export default withHelp(observer(ProductsView), productsToolbar);
