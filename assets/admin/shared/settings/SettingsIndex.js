import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import styles from './SettingsIndex.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.settings.${key}`, parameters);

const MARKS = { changed: 'mark_changed', error: 'mark_error', attention: 'mark_attention' };

// A sentence that cannot be formatted (a parameter missing while the editor types) leaves the entry without one.
function summaryText(summary) {
  try {
    return summary ? translate(summary.key, summary.parameters) : null;
  } catch {
    return null;
  }
}

function Entry({ entry, current, onJump }) {
  const summary = summaryText(entry.summary);

  return h('li', null,
    h('a', {
      href: `#${entry.id}`,
      'aria-current': current ? 'true' : 'false',
      onClick: (event) => {
        event.preventDefault();
        onJump(entry.id);
      },
    },
    h('span', { className: styles.name },
      entry.title,
      entry.mark ? h('span', { className: `${styles.mark} ${styles[entry.mark]}` }, t(MARKS[entry.mark])) : null),
    summary ? h('span', { className: styles.summary }, summary) : null));
}

/** Technical sections are listed apart, under *For administrators*. */
export default function SettingsIndex({ entries, current, onJump }) {
  const main = entries.filter((entry) => !entry.technical);
  const technical = entries.filter((entry) => entry.technical);
  const list = (items) => h('ol', null, items.map((entry) => h(Entry, { key: entry.id, entry, current: entry.id === current, onJump })));

  return h('nav', { className: styles.index, 'aria-label': t('index_label') },
    list(main),
    technical.length > 0 ? h('p', { className: styles.group }, t('technical')) : null,
    technical.length > 0 ? list(technical) : null);
}
