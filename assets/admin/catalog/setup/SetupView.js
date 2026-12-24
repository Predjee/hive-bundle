import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { Badge, ListFrame } from '../../shared/ui';
import {
  OpeningSelection, WorkspaceEmpty, WorkspaceList, WorkspaceRow, WorkspaceRows, emptyStateOf,
} from '../../shared/workspace';
import SetupStore from './SetupStore';
import { flagsOf, summaryOf } from './setupKinds';
import { localeChoice } from '../products/productsToolbar';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.setup.${key}`, parameters);

/** One list of the catalogue's setup (product types, properties or tabs); a row opens its document. */
class SetupView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new SetupStore(this.kind, this.locale);
    this.selection = new OpeningSelection(`hive-setup-${this.kind}`, (id) => props.router.navigate(this.options.editView, { id, locale: this.locale }));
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

  get kind() {
    return this.props.route.options.kind;
  }

  get locale() {
    return this.props.router.attributes.locale;
  }

  add = () => this.props.router.navigate(this.options.addView, { locale: this.locale });

  render() {
    const state = emptyStateOf({ rows: this.store.rows, counts: [], chip: 'all', search: this.store.trimmedSearch });

    return h(ListFrame, { 'data-hive-screen': `setup-${this.kind}` },
      h(WorkspaceList, {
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
        opens: true,
        renderRow: (row, rowProps) => h(WorkspaceRow, {
          ...rowProps,
          key: row.id,
          id: row.id,
          title: row.label,
          sub: summaryOf(this.kind, row, t),
          badge: flagsOf(this.kind, row).map((flag) => h(Badge, { key: flag }, t(`column.${flag}`))),
        }),
      })));
  }
}

export default withHelp(observer(SetupView), function () {
  return {
    locale: localeChoice(this.options.locales, this.locale, (locale) => this.props.router.navigate(this.props.router.route.name, { locale })),
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
