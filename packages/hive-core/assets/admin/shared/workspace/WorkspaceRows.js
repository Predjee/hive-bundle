import React from 'react';
import { observer } from 'mobx-react';
import { classNames } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;

/**
 * The rows of a workspace as one listbox: arrow keys, Home, End and Enter move through them (`WorkspaceSelection`).
 * `renderRow(row, { optionId, active, onSelect })` draws one row, usually a `WorkspaceRow`. A list whose rows `opens`
 * their record takes an `OpeningSelection` and scrolls with the page. While `marks` is active every row is a checkbox.
 */
function WorkspaceRows({ selection, rows, label, loading, hasPane = false, opens = false, marks = null, renderRow }) {
  if (marks?.active) {
    return h('ul', { 'aria-label': label, className: classNames(styles.rows, opens && styles.opens) },
      rows.map((row) => renderRow(row, { check: { checked: marks.has(row.id), disabled: marks.busy, onChange: () => marks.toggle(row.id) } })));
  }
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
    className: classNames(styles.rows, opens && styles.opens),
    onKeyDown: (event) => selection.handleListKeyDown(event, ids),
  }, rows.map((row) => renderRow(row, {
    optionId: selection.optionId(row.id),
    active: row.id === activeId,
    onSelect: (id) => selection.choose(id),
  })));
}

export default observer(WorkspaceRows);
