import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.workspace.batch.${key}`, parameters);

/** The bar above the rows while an editor ticks them: how many, all of them, and what to do with them: `onClick`, or `href(ids)` for a page. */
function WorkspaceBatch({ marks, rows, actions }) {
  const count = marks.ids.length;
  const isAll = rows.length > 0 && rows.every((row) => marks.has(row.id));

  return h('div', { className: styles.batch, role: 'group', 'aria-label': t('label') },
    h('div', { className: styles.batchHead },
      h('label', { className: styles.batchAll },
        h('input', { type: 'checkbox', checked: isAll, disabled: marks.busy, onChange: () => marks.toggleAll(rows) }),
        h('span', { 'aria-live': 'polite' }, count === 0 ? t('all') : t('count', { count }))),
      h(Button, { variant: 'ghost', small: true, disabled: marks.busy, onClick: marks.stop }, t('stop'))),
    h('div', { className: styles.batchActions }, actions.map((one) => h(Button, {
      key: one.key,
      small: true,
      icon: one.icon,
      loading: marks.busy,
      ...(one.href && count > 0 ? { href: one.href(marks.ids), target: '_blank', rel: 'noopener' } : { disabled: marks.busy || count === 0, onClick: one.onClick }),
    }, one.label))));
}

export default observer(WorkspaceBatch);
