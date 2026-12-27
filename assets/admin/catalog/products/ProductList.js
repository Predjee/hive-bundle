import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterTokens } from '../../shared/ui';
import { WorkspaceEmpty, WorkspaceList, emptyStateOf } from '../../shared/workspace';
import ProductFilters from './ProductFilters';
import { KNOWN_CHIPS, filterTokens, isFiltering, withoutToken } from './productListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.product.${key}`, parameters);
const SEARCH_ID = 'hive-products-search';

function emptyOf(store, onAdd) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch, filtering: store.filtering });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next'), action: onAdd ? { label: t('add_first'), primary: true, onClick: onAdd } : null });
  }

  const message = store.trimmedSearch !== ''
    ? t('empty_search', { search: store.trimmedSearch })
    : store.filtering ? t('empty_filters') : t(`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`);

  return h(WorkspaceEmpty, { message, action: { label: t('show_all'), onClick: store.showAll } });
}

/** Search, the Show menu, the filter and its tokens over a ProductStore; `children` is the listbox of rows. */
function ProductList({ store, onAdd, children }) {
  const tokens = filterTokens(store.filters, store.groups);
  const removeToken = (key) => {
    const filters = withoutToken(store.filters, key);
    store.applyFilters(filters);
    if (!isFiltering(filters)) {
      window.requestAnimationFrame(() => document.getElementById(SEARCH_ID)?.focus());
    }
  };

  return h(WorkspaceList, {
    store,
    label: t('products'),
    search: { id: SEARCH_ID, label: t('search'), placeholder: t('search_placeholder') },
    chipsLabel: t('show'),
    filterControl: store.groups.length > 0
      ? h(ProductFilters, { filters: store.filters, groups: store.groups, activeCount: tokens.length, onChange: store.applyFilters })
      : null,
    tokens: h(FilterTokens, { label: t('filter_active'), filters: tokens, onRemove: removeToken }),
    empty: emptyOf(store, onAdd),
  }, children);
}

export default observer(ProductList);
