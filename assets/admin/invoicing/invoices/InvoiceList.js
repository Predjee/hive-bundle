import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterTokens } from '../../shared/ui';
import { WorkspaceEmpty, WorkspaceList, emptyStateOf } from '../../shared/workspace';
import InvoiceFilters from './InvoiceFilters';
import { KNOWN_CHIPS, filterTokens, isFiltering, withoutToken } from './invoiceListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoices.${key}`, parameters);
const SEARCH_ID = 'hive-invoices-search';

function emptyOf(store) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: store.filtering });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next') });
  }

  const message = store.trimmedSearch !== ''
    ? t('empty_search', { search: store.trimmedSearch })
    : store.filtering ? t('empty_filters') : t(`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`);

  return h(WorkspaceEmpty, { message, action: { label: t('show_all'), onClick: store.showAll } });
}

/** Search, filters and view chips over the rows of an InvoiceStore; `children` is the listbox of rows. */
function InvoiceList({ store, locale, children }) {
  const tokens = filterTokens(store.filters, { forms: store.forms, t, locale });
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
    chipsLabel: t('chips'),
    filterControl: h(InvoiceFilters, {
      filters: store.filters,
      forms: store.forms,
      activeCount: tokens.length,
      onChange: store.applyFilters,
      onChangeLater: store.applyFiltersLater,
    }),
    tokens: h(FilterTokens, { label: t('filter.active'), filters: tokens, onRemove: removeToken }),
    empty: emptyOf(store),
  }, children);
}

export default observer(InvoiceList);
