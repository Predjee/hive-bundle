import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { Badge, ConsequenceDialog } from '../../shared/ui';
import {
  Workspace, WorkspaceEmpty, WorkspaceList, WorkspacePane, WorkspaceRow, WorkspaceRows, WorkspaceSelection, emptyStateOf, nextAfterRemoval,
} from '../../shared/workspace';
import SetupDetail from './SetupDetail';
import SetupStore from './SetupStore';
import { flagsOf, summaryOf } from './setupKinds';
import { localeChoice } from '../products/productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.setup.${key}`, parameters);

/** One list of the catalogue's setup (product types, properties or tabs) beside the chosen one. */
class SetupView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { deleteOpen: false });
    this.store = new SetupStore(this.kind, this.locale);
    this.selection = new WorkspaceSelection(props.router, 'item', `hive-setup-${this.kind}`);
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

  get kind() {
    return this.props.route.options.kind;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  add = () => this.props.router.navigate(this.options.addView, { locale: this.locale });

  edit = () => this.props.router.navigate(this.options.editView, { id: this.selection.selectedId, locale: this.locale });

  handleDelete = () => {
    const id = this.selection.selectedId;
    const next = nextAfterRemoval(this.store.rows.map((row) => row.id), id);

    return this.store.remove(id).then(() => {
      this.set({ deleteOpen: false });
      this.selection.select(next);
      this.store.load(1);
    });
  };

  renderList(hasRows) {
    const state = emptyStateOf({ rows: this.store.rows, counts: [], chip: 'all', search: this.store.trimmedSearch });

    return h(WorkspaceList, {
      store: this.store,
      label: t(`list.${this.kind}`),
      search: { id: `hive-setup-${this.kind}-search`, label: t('search'), placeholder: t('search_placeholder') },
      empty: state === null ? null : h(WorkspaceEmpty, state === 'none'
        ? { message: t(`empty.${this.kind}`), action: this.options.addView ? { label: translate('sulu_admin.add'), primary: true, onClick: this.add } : null }
        : { message: t('empty_search', { search: this.store.trimmedSearch }), action: { label: t('show_all'), onClick: this.store.showAll } }),
    }, h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t(`list.${this.kind}`),
      loading: this.store.loading,
      hasPane: this.selection.showsPane(hasRows),
      renderRow: (row, rowProps) => h(WorkspaceRow, {
        ...rowProps,
        key: row.id,
        id: row.id,
        title: row.label,
        sub: summaryOf(this.kind, row, t),
        badge: flagsOf(this.kind, row).map((flag) => h(Badge, { key: flag }, t(`column.${flag}`))),
      }),
    }));
  }

  render() {
    const hasRows = this.store.rows.length > 0;
    const id = this.selection.selectedId;

    return h(React.Fragment, null,
      h(Workspace, {
        selection: this.selection,
        screen: `setup-${this.kind}`,
        hasRows,
        list: this.renderList(hasRows),
        pane: h(WorkspacePane, { selection: this.selection, label: this.selectedRow?.label ?? t('pane'), hint: t('pick_one'), hasRows },
          id ? h(SetupDetail, { key: id, kind: this.kind, row: this.selectedRow, deletable: this.options.deletable === true, onEdit: this.edit, onDelete: () => this.set({ deleteOpen: true }) }) : null),
      }),
      h(ConsequenceDialog, {
        open: this.deleteOpen,
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow?.label ?? '' })],
        irreversibleText: t('delete.irreversible'),
        action: translate('sulu_admin.delete'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ deleteOpen: false }),
      }));
  }
}

export default withHelp(observer(SetupView), function () {
  return {
    locale: localeChoice(this.options.locales, this.locale, (locale) => this.props.router.navigate(this.props.router.route.name, { locale })),
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
