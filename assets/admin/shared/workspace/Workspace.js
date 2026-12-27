import React from 'react';
import { observer } from 'mobx-react';
import { WorkspaceFrame } from '../ui';

const h = React.createElement;

/** The workspace frame with the list, the pane or both, as the screen's width and the selection allow. */
function Workspace({ selection, screen, hasRows, list, pane }) {
  return h(WorkspaceFrame, {
    'data-hive-screen': screen,
    narrow: selection.narrow,
    list: selection.showsList ? list : null,
    detail: selection.showsPane(hasRows) ? pane : null,
  });
}

export default observer(Workspace);
