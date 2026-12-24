import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ListFrame } from '../../shared/ui';
import { OpeningSelection, WorkspaceRows } from '../../shared/workspace';
import { countQuery, encodeScope } from '../bulk/bulkScope';
import { exportUrl } from '../transfer/transferModel';
import ProductList from './ProductList';
import ProductRow from './ProductRow';
import ProductStore from './ProductStore';
import { scopeOf } from './productListState';
import productsToolbar from './productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.product.${key}`, parameters);

/** The products of one content language; a row opens the product. */
class ProductsView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new ProductStore(this.locale);
    this.selection = new OpeningSelection('hive-products', (id) => this.navigate(this.options.editView, { id }));
  }

  componentDidMount() {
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
    this.store.dispose();
  }

  get options() {
    return this.props.router.route.options;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  get scope() {
    return scopeOf({ chip: this.store.chip, filters: this.store.filters, search: this.store.trimmedSearch });
  }

  navigate = (view, attributes = {}) => this.props.router.navigate(view, { locale: this.locale, ...attributes });

  add = () => this.navigate(this.options.addView);

  changeMany = () => this.navigate(this.options.bulkEditView, { scope: encodeScope(this.scope) });

  importMany = () => this.navigate(this.options.importView);

  exportShown = () => window.location.assign(exportUrl(countQuery(this.scope, this.locale)));

  changeLocale = (locale) => this.props.router.navigate(this.props.router.route.name, { locale });

  render() {
    return h(ListFrame, { 'data-hive-screen': 'products' },
      h(ProductList, { store: this.store, onAdd: this.options.addView ? this.add : null }, h(WorkspaceRows, {
        selection: this.selection,
        rows: this.store.rows,
        label: t('products'),
        loading: this.store.loading,
        opens: true,
        renderRow: (row, rowProps) => h(ProductRow, { ...rowProps, key: row.id, row }),
      })));
  }
}

export default withHelp(observer(ProductsView), productsToolbar);
