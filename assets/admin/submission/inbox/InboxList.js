import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterTokens } from '../../shared/ui';
import { WorkspaceList, emptyStateOf } from '../../shared/workspace';
import FilterPanel from './FilterPanel';
import InboxEmpty from './InboxEmpty';
import { filterTokens, isFiltering, withoutToken } from './inboxFilterState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);
const SEARCH_ID = 'hive-inbox-search';

/** Search, filters and view chips over the rows of an InboxStore; `children` is the listbox of rows. */
function InboxList({ store, locale, onPutOnline, batch, children }) {
  const empty = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: store.filtering });
  const tokens = filterTokens(store.filters, { questions: store.questions, followUp: store.followUp, t, locale });
  // When the last token is gone, focus goes back to the search the tokens sit under.
  const removeToken = (id) => {
    const filters = withoutToken(store.filters, id);
    store.applyFilters(filters);
    if (!isFiltering(filters)) {
      window.requestAnimationFrame(() => document.getElementById(SEARCH_ID)?.focus());
    }
  };

  return h(WorkspaceList, {
    store,
    label: t('list'),
    search: { id: SEARCH_ID, label: t('search'), placeholder: t('search_placeholder') },
    chipsLabel: t('filters'),
    filterControl: h(FilterPanel, {
      filters: store.filters,
      questions: store.questions,
      followUp: store.followUp,
      activeCount: tokens.length,
      onChange: store.applyFilters,
      onChangeLater: store.applyFiltersLater,
    }),
    tokens: h(FilterTokens, { label: t('filter.active'), filters: tokens, onRemove: removeToken }),
    empty: empty ? h(InboxEmpty, { state: empty, store, onPutOnline }) : null,
    batch,
  }, children);
}

export default observer(InboxList);
