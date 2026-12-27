import React from 'react';
import { classNames } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;

function parts({ title, sub, detail, amount, badge }) {
  return [
    h('span', { key: 'main', className: styles.main },
      h('span', { className: styles.title }, title),
      sub ? h('span', { className: styles.sub }, sub) : null,
      detail ? h('span', { className: styles.detail }, detail) : null),
    h('span', { key: 'meta', className: styles.meta },
      amount ? h('span', { className: styles.amount }, amount) : null,
      badge),
  ];
}

/**
 * One record in a workspace listbox: an optional `leading` mark (an avatar), its title, a line under it and a muted
 * `detail` (a date), and on the right an `amount` over a `badge`. `depth` indents a row of a tree under its parent.
 * With `check` (`{ checked, disabled, onChange }`) it is a checkbox to tick instead.
 */
export default function WorkspaceRow({ id, optionId, active, onSelect, check = null, leading = null, depth = 0, ...record }) {
  if (check) {
    return h('li', null,
      h('label', { className: classNames(styles.row, check.checked && styles.checked) },
        h('input', { type: 'checkbox', checked: check.checked, disabled: check.disabled, onChange: check.onChange }),
        ...parts(record)));
  }

  return h('li', {
    id: optionId,
    role: 'option',
    'aria-selected': active ? 'true' : 'false',
    className: classNames(styles.row, !leading && styles.plain),
    style: { '--hive-depth': depth },
    onClick: () => onSelect(id),
  },
  leading,
  ...parts(record));
}
