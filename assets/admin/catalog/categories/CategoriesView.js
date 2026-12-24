import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ConsequenceDialog } from '../../shared/ui';
import {
  Workspace, WorkspaceEmpty, WorkspaceList, WorkspacePane, WorkspaceRows, WorkspaceSelection, emptyStateOf, nextAfterRemoval,
} from '../../shared/workspace';
import CategoryDetail from './CategoryDetail';
import CategoryRow from './CategoryRow';
import CategoryStore from './CategoryStore';
import MoveDialog from './MoveDialog';
import { TOP } from './categoryOutline';
import { localeChoice } from '../products/productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.category.${key}`, parameters);

/** Every category as a tree beside the chosen one; the chosen one is the `category` attribute. */
class CategoriesView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { dialog: null });
    this.store = new CategoryStore(this.locale);
    this.selection = new WorkspaceSelection(props.router, 'category', 'hive-categories');
    this.set = action((values) => Object.assign(this, values));
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
  }

  componentDidUpdate() {
    if (this.store.locale !== this.locale) {
      this.store.locale = this.locale;
      this.store.load(1);
    }
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  get options() {
    return this.props.route.options;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  add = (parentId = null) => this.props.router.navigate(this.options.addView, { locale: this.locale, ...(parentId ? { parentId } : {}) });

  get actions() {
    const id = this.selection.selectedId;
    const { addView, movable, deletable } = this.options;

    return {
      edit: () => this.props.router.navigate(this.options.editView, { id, locale: this.locale }),
      addBelow: addView ? () => this.add(id) : null,
      move: movable ? () => this.set({ dialog: 'move' }) : null,
      remove: deletable ? () => this.set({ dialog: 'delete' }) : null,
    };
  }

  handleMove = (destination) => this.store.move(this.selection.selectedId, destination ?? TOP).then(() => {
    this.set({ dialog: null });
    this.store.load(1);
  });

  handleDelete = () => {
    const id = this.selection.selectedId;
    const next = nextAfterRemoval(this.store.rows.map((row) => row.id), id);

    return this.store.remove(id).then(() => {
      this.set({ dialog: null });
      this.selection.select(next);
      this.store.load(1);
    });
  };

  renderList(hasRows) {
    const state = emptyStateOf({ rows: this.store.rows, counts: [], chip: 'all', search: this.store.trimmedSearch });
    const searching = this.store.trimmedSearch !== '';

    return h(WorkspaceList, {
      store: this.store,
      label: t('categories'),
      search: { id: 'hive-categories-search', label: t('search'), placeholder: t('search_placeholder') },
      empty: state === null ? null : h(WorkspaceEmpty, state === 'none'
        ? { message: t('empty'), next: t('empty_next'), action: this.options.addView ? { label: t('add_first'), primary: true, onClick: () => this.add() } : null }
        : { message: t('empty_search', { search: this.store.trimmedSearch }), action: { label: t('show_all'), onClick: this.store.showAll } }),
    }, h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('categories'),
      loading: this.store.loading,
      hasPane: this.selection.showsPane(hasRows),
      renderRow: (row, rowProps) => h(CategoryRow, { ...rowProps, key: row.id, row, searching }),
    }));
  }

  render() {
    const hasRows = this.store.rows.length > 0;
    const id = this.selection.selectedId;

    return h(React.Fragment, null,
      h(Workspace, {
        selection: this.selection,
        screen: 'categories',
        hasRows,
        list: this.renderList(hasRows),
        pane: h(WorkspacePane, { selection: this.selection, label: this.selectedRow?.name ?? t('pane'), hint: t('pick_one'), hasRows },
          id ? h(CategoryDetail, { key: id, row: this.selectedRow, actions: this.actions }) : null),
      }),
      h(MoveDialog, { open: this.dialog === 'move', rows: this.store.rows, row: this.selectedRow, onCancel: () => this.set({ dialog: null }), onMove: this.handleMove }),
      h(ConsequenceDialog, {
        open: this.dialog === 'delete',
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow?.name ?? '' })],
        irreversibleText: t('delete.irreversible'),
        action: translate('sulu_admin.delete'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ dialog: null }),
      }));
  }
}

export default withHelp(observer(CategoriesView), function () {
  return {
    locale: localeChoice(this.options.locales, this.locale, (locale) => this.props.router.navigate(this.props.router.route.name, { locale })),
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: () => this.add() }] : [],
  };
});
