import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../help';
import { localeChoice } from '../localeChoice';
import { Badge, ListFrame } from '../ui';
import { OpeningSelection, WorkspaceEmpty, WorkspaceList, WorkspaceRow, WorkspaceRows, emptyStateOf } from '../workspace';
import RecordListStore from './RecordListStore';
import { describe } from './recordRows';

const h = React.createElement;

/** A short list whose rows open a record; the view's options say of what (`RecordList` in PHP). */
class RecordListView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new RecordListStore(this.options.resourceKey, this.locale);
    this.selection = new OpeningSelection(this.options.resourceKey, (id) => this.open(this.store.rows.find((row) => row.id === id)?.opens ?? id));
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

  open = (id) => {
    const record = { [this.options.opensAs ?? 'id']: id };
    this.props.router.navigate(this.options.editView, this.locale ? { ...record, locale: this.locale } : record);
  };

  add = () => this.props.router.navigate(this.options.addView, this.locale ? { locale: this.locale } : {});

  renderEmpty() {
    const { texts } = this.options;
    const state = emptyStateOf({ rows: this.store.rows, counts: [], chip: 'all', search: this.store.trimmedSearch });
    if (state === null) {
      return null;
    }
    if (state !== 'none') {
      return h(WorkspaceEmpty, {
        message: translate('yiggle_hive.records.empty_search', { search: this.store.trimmedSearch }),
        action: { label: translate('yiggle_hive.records.show_all'), onClick: this.store.showAll },
      });
    }

    return h(WorkspaceEmpty, {
      message: translate(texts.empty),
      next: texts.emptyNext ? translate(texts.emptyNext) : null,
      action: this.options.addView ? { label: translate('sulu_admin.add'), primary: true, onClick: this.add } : null,
    });
  }

  renderRow = (row, rowProps) => {
    const { title, sub, badges } = describe(this.options.resourceKey, row);

    return h(WorkspaceRow, {
      ...rowProps,
      key: row.id,
      id: row.id,
      title,
      sub,
      badge: badges.map((badge) => h(Badge, { key: badge.text, tone: badge.tone }, badge.text)),
    });
  };

  render() {
    const { resourceKey, texts } = this.options;
    const label = translate(texts.label);

    return h(ListFrame, { 'data-hive-screen': `records-${resourceKey}` },
      h(WorkspaceList, {
        store: this.store,
        label,
        search: texts.searchPlaceholder
          ? { id: `${resourceKey}-search`, label: translate('yiggle_hive.records.search'), placeholder: translate(texts.searchPlaceholder) }
          : null,
        empty: this.renderEmpty(),
      }, h(WorkspaceRows, {
        selection: this.selection,
        rows: this.store.rows,
        label,
        loading: this.store.loading,
        opens: true,
        renderRow: this.renderRow,
      })));
  }
}

export default withHelp(observer(RecordListView), function () {
  return {
    locale: localeChoice(this.options.locales, this.locale, (locale) => this.props.router.navigate(this.props.router.route.name, { locale })),
    items: this.options.addView ? [{ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add }] : [],
  };
});
