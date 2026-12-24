import React from 'react';
import { observer } from 'mobx-react';
import styles from './Workspace.scss';

const h = React.createElement;

/**
 * The rows of a workspace as one listbox: arrow keys, Home, End and Enter move through them (`WorkspaceSelection`).
 * `renderRow(row, { optionId, active, onSelect })` draws one row, usually a `WorkspaceRow`.
 */
function WorkspaceRows({ selection, rows, label, loading, hasPane, renderRow }) {
  const ids = rows.map((row) => row.id);
  const activeId = selection.activeId;

  return h('ul', {
    ref: selection.listRef,
    role: 'listbox',
    tabIndex: 0,
    'aria-label': label,
    'aria-controls': hasPane ? selection.paneId : undefined,
    'aria-activedescendant': activeId ? selection.optionId(activeId) : undefined,
    'aria-busy': loading ? 'true' : undefined,
    className: styles.rows,
    onKeyDown: (event) => selection.handleListKeyDown(event, ids),
  }, rows.map((row) => renderRow(row, {
    optionId: selection.optionId(row.id),
    active: row.id === activeId,
    onSelect: (id) => selection.select(id),
  })));
}

export default observer(WorkspaceRows);
