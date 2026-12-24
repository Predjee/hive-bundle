import React from 'react';
import { classNames } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;

/**
 * One record in a workspace listbox: an optional `leading` mark (an avatar), its title, a line under it and a muted
 * `detail` (a date), and on the right an `amount` over a `badge`. `depth` indents a row of a tree under its parent.
 */
export default function WorkspaceRow({ id, optionId, active, onSelect, leading = null, title, sub = null, detail = null, amount = null, badge = null, depth = 0 }) {
  return h('li', {
    id: optionId,
    role: 'option',
    'aria-selected': active ? 'true' : 'false',
    className: classNames(styles.row, !leading && styles.plain),
    style: { '--hive-depth': depth },
    onClick: () => onSelect(id),
  },
  leading,
  h('span', { className: styles.main },
    h('span', { className: styles.title }, title),
    sub ? h('span', { className: styles.sub }, sub) : null,
    detail ? h('span', { className: styles.detail }, detail) : null),
  h('span', { className: styles.meta },
    amount ? h('span', { className: styles.amount }, amount) : null,
    badge));
}
