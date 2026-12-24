import React from 'react';
import { Button } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;

/** Why the list is empty, what follows from it, and the one action that helps. */
export default function WorkspaceEmpty({ message, next = null, action = null }) {
  return h('div', { className: styles.empty },
    h('p', null, message),
    next ? h('p', null, next) : null,
    action ? h(Button, { variant: action.primary ? 'primary' : 'ghost', small: !action.primary, onClick: action.onClick }, action.label) : null);
}
