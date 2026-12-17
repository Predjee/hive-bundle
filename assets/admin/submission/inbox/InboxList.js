import React from 'react';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, FilterTokens, SearchField, ViewChips } from '../../shared/ui';
import FilterPanel from './FilterPanel';
import InboxEmpty from './InboxEmpty';
import { filterTokens, isFiltering, withoutToken } from './inboxFilterState';
import { emptyStateOf, hasMore } from './inboxState';
import styles from './InboxView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);
const SEARCH_ID = 'hive-inbox-search';

/**
 * Search, filters and view chips over the rows of an InboxStore. `children` is the listbox of rows, shown unless the
 * list failed or is empty.
 */
function InboxList({ store, locale, onPutOnline, children }) {
  const empty = store.loading && store.rows.length === 0
    ? null
    : emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: store.filtering });
  const tokens = filterTokens(store.filters, { questions: store.questions, followUp: store.followUp, t, locale });
  // When the last token is gone, focus goes back to the search the tokens sit under.
  const removeToken = (id) => {
    const filters = withoutToken(store.filters, id);
    store.applyFilters(filters);
    if (!isFiltering(filters)) {
      window.requestAnimationFrame(() => document.getElementById(SEARCH_ID)?.focus());
    }
  };

  return h(Card, { as: 'section', 'aria-label': t('list'), className: styles.list },
    h('div', { className: styles.find },
      h(SearchField, { id: SEARCH_ID, label: t('search'), placeholder: t('search_placeholder'), value: store.search, onChange: store.changeSearch }),
      h(FilterPanel, {
        filters: store.filters,
        questions: store.questions,
        followUp: store.followUp,
        activeCount: tokens.length,
        onChange: store.applyFilters,
        onChangeLater: store.applyFiltersLater,
      })),
    h(FilterTokens, { label: t('filter.active'), filters: tokens, onRemove: removeToken }),
    h(ViewChips, {
      label: t('filters'),
      views: store.counts.map((count) => ({ id: count.key, label: count.label, count: count.count })),
      active: store.chip,
      onSelect: store.chooseChip,
    }),
    store.failed
      ? h('p', { role: 'alert', className: styles.error }, t('load_error'))
      : empty ? h(InboxEmpty, { state: empty, store, onPutOnline }) : children,
    store.loading && store.rows.length === 0 ? h(Loader) : null,
    hasMore(store.rows, store.total) && !store.failed
      ? h('div', { className: styles.more }, h(Button, { variant: 'ghost', small: true, disabled: store.loading, onClick: () => store.load(store.page + 1) }, t('load_more')))
      : null);
}

export default observer(InboxList);
