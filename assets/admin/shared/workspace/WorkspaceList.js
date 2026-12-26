import React from 'react';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, SearchField, ViewMenu } from '../ui';
import WorkspaceBatch from './WorkspaceBatch';
import WorkspaceFailure from './WorkspaceFailure';
import { hasMore, viewsOf } from './workspaceState';
import styles from './Workspace.scss';

const h = React.createElement;

/**
 * The list side of a workspace over a `WorkspaceListStore`: the search, under it the view menu (for a list with views)
 * with `filterControl` beside it, `tokens`, then `children` (the rows), or `empty` once nothing shows. With `batch`
 * (`{ marks, actions }`) the editor can tick rows and do something with all of them.
 */
function WorkspaceList({ store, label, search = null, chipsLabel, filterControl = null, tokens = null, empty = null, batch = null, children }) {
  const waiting = store.loading && store.rows.length === 0;
  const choosing = batch?.marks.active === true;

  return h(Card, { as: 'section', 'aria-label': label, className: styles.list },
    search ? h(SearchField, { id: search.id, label: search.label, placeholder: search.placeholder, value: store.search, onChange: store.changeSearch }) : null,
    !choosing && (store.counts.length > 0 || filterControl)
      ? h('div', { className: styles.controls },
        store.counts.length > 0 ? h(ViewMenu, { label: chipsLabel, views: viewsOf(store.counts), active: store.chip, onSelect: store.chooseChip }) : h('span'),
        h('div', { className: styles.controlsEnd },
          batch && store.rows.length > 1 ? h(Button, { variant: 'ghost', small: true, onClick: batch.marks.start }, translate('yiggle_hive.workspace.batch.select')) : null,
          filterControl))
      : null,
    choosing ? h(WorkspaceBatch, { marks: batch.marks, rows: store.rows, actions: batch.actions }) : null,
    tokens,
    store.failed ? h(WorkspaceFailure, { failure: store.failure }) : (!waiting && empty) || children,
    waiting ? h(Loader) : null,
    hasMore(store.rows, store.total) && !store.failed
      ? h('div', { className: styles.more }, h(Button, { variant: 'ghost', small: true, disabled: store.loading, onClick: () => store.load(store.page + 1) }, translate('yiggle_hive.workspace.load_more')))
      : null);
}

export default observer(WorkspaceList);
