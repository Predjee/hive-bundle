import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ListFrame } from '../../shared/ui';
import { OpeningSelection, WorkspaceEmpty, WorkspaceList, WorkspaceRows, emptyStateOf } from '../../shared/workspace';
import CategoryRow from './CategoryRow';
import CategoryStore from './CategoryStore';
import { localeChoice } from '../products/productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.category.${key}`, parameters);

/** Every category as a tree; a row opens the category, where it can be moved or get a category below it. */
class CategoriesView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new CategoryStore(this.locale);
    this.selection = new OpeningSelection('hive-categories', (id) => props.router.navigate(this.options.editView, { id, locale: this.locale }));
  }

  componentDidMount() {
    this.store.load(1);
  }

  componentDidUpdate() {
    if (this.store.locale !== this.locale) {
      this.store.locale = this.locale;
      this.store.load(1);
    }
  }

  componentWillUnmount() {
    this.store.dispose();
  }

  get options() {
    return this.props.route.options;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  add = () => this.props.router.navigate(this.options.addView, { locale: this.locale });

  render() {
    const state = emptyStateOf({ rows: this.store.rows, counts: [], chip: 'all', search: this.store.trimmedSearch });
    const searching = this.store.trimmedSearch !== '';

    return h(ListFrame, { 'data-hive-screen': 'categories' },
      h(WorkspaceList, {
        store: this.store,
        label: t('categories'),
        search: { id: 'hive-categories-search', label: t('search'), placeholder: t('search_placeholder') },
        empty: state === null ? null : h(WorkspaceEmpty, state === 'none'
          ? { message: t('empty'), next: t('empty_next'), action: this.options.addView ? { label: t('add_first'), primary: true, onClick: this.add } : null }
          : { message: t('empty_search', { search: this.store.trimmedSearch }), action: { label: t('show_all'), onClick: this.store.showAll } }),
      }, h(WorkspaceRows, {
        selection: this.selection,
        rows: this.store.rows,
        label: t('categories'),
        loading: this.store.loading,
        opens: true,
        renderRow: (row, rowProps) => h(CategoryRow, { ...rowProps, key: row.id, row, searching }),
      })));
  }
}

export default withHelp(observer(CategoriesView), function () {
  return {
    locale: localeChoice(this.options.locales, this.locale, (locale) => this.props.router.navigate(this.props.router.route.name, { locale })),
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
