import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;

/**
 * The chosen record beside the list, or on its own with a way back on a narrow screen. `hint` asks to choose a row
 * while none is chosen and there are rows to choose from.
 */
function WorkspacePane({ selection, label, hint, hasRows, children }) {
  const chosen = selection.selectedId !== null;

  return h(Card, {
    as: 'section',
    id: selection.paneId,
    ref: selection.paneRef,
    tabIndex: -1,
    'aria-label': label,
    'aria-live': 'polite',
    flush: true,
    className: styles.pane,
    onKeyDown: selection.handlePaneKeyDown,
  },
  selection.narrow
    ? h('div', { className: styles.back }, h(Button, { variant: 'ghost', small: true, icon: 'chevronLeft', onClick: () => selection.select(null) }, translate('yiggle_hive.workspace.back_to_list')))
    : null,
  chosen ? children : hasRows ? h('p', { className: styles.hint }, hint) : null);
}

export default observer(WorkspacePane);
