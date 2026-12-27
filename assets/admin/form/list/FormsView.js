import React from 'react';
import { when } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { ListFrame } from '../../shared/ui';
import { OpeningSelection, WorkspaceEmpty, WorkspaceList, WorkspaceRows, emptyStateOf } from '../../shared/workspace';
import FormRow from './FormRow';
import FormStore from './FormStore';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.${key}`, parameters);

function emptyOf(store, onAdd, { emptyTitle, emptyText }) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return h(WorkspaceEmpty, {
      message: emptyTitle ? translate(emptyTitle) : t('list_empty'),
      next: emptyText ? translate(emptyText) : t('list_empty_next'),
      action: onAdd ? { label: emptyTitle ? translate('sulu_admin.add') : t('list_add_first'), primary: true, onClick: onAdd } : null,
    });
  }

  return h(WorkspaceEmpty, { message: store.trimmedSearch ? t('list_nothing_found', { search: store.trimmedSearch }) : t('list_view_empty'), action: { label: t('list_show_all'), onClick: store.showAll } });
}

/** The forms, of every kind or of one; a row opens the form. */
class FormsView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new FormStore(this.options.kind ?? null);
    this.selection = new OpeningSelection('hive-forms', (id) => this.props.router.navigate(this.options.editView, { id }));
  }

  componentDidMount() {
    this.store.load(1);
    // A checkout is no list of forms: the only one opens at once.
    if (this.options.opensOnly) {
      this.stopWaiting = when(() => this.store.rows.length > 0, () => this.store.rows.length === 1 && this.props.router.redirect(this.options.editView, { id: this.store.rows[0].id }));
    }
  }

  componentWillUnmount() {
    this.stopWaiting?.();
    this.store.dispose();
  }

  get options() {
    return this.props.router.route.options;
  }

  add = () => this.props.router.navigate(this.options.addView);

  render() {
    const onAdd = this.options.addView ? this.add : null;

    return h(ListFrame, { 'data-hive-screen': 'forms' },
      h(WorkspaceList, {
        store: this.store,
        label: translate(this.options.title),
        chipsLabel: t('list_views'),
        search: { id: 'hive-forms-search', label: t('list_search'), placeholder: t('list_search_placeholder') },
        empty: emptyOf(this.store, onAdd, this.options),
      }, h(WorkspaceRows, {
        selection: this.selection,
        rows: this.store.rows,
        label: translate(this.options.title),
        loading: this.store.loading,
        opens: true,
        renderRow: (row, rowProps) => h(FormRow, { ...rowProps, key: row.id, row }),
      })));
  }
}

export default withHelp(observer(FormsView), function () {
  return {
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
