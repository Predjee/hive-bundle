import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { WorkspaceEmpty, WorkspaceList, emptyStateOf } from '../../shared/workspace';
import { KNOWN_CHIPS } from './discountListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.discount_codes.${key}`, parameters);

function emptyOf(store, onAdd) {
  const state = emptyStateOf({ rows: store.rows, counts: store.counts, chip: store.chip, search: store.trimmedSearch });
  if (state === null) {
    return null;
  }
  if (state === 'none') {
    return h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next'), action: onAdd ? { label: t('add_first'), primary: true, onClick: onAdd } : null });
  }

  const message = store.trimmedSearch !== ''
    ? t('empty_search', { search: store.trimmedSearch })
    : t(`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`);

  return h(WorkspaceEmpty, { message, action: { label: t('show_all'), onClick: store.showAll } });
}

/** Search and view chips over the rows of a DiscountStore; `children` is the listbox of rows. */
function DiscountList({ store, onAdd, children }) {
  return h(WorkspaceList, {
    store,
    label: t('list'),
    search: { id: 'hive-discounts-search', label: t('search'), placeholder: t('search_placeholder') },
    chipsLabel: t('chips'),
    empty: emptyOf(store, onAdd),
  }, children);
}

export default observer(DiscountList);
