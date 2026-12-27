import React from 'react';
import styles from './RecordSummary.scss';

const h = React.createElement;

/**
 * The chosen record at the top of a workspace pane: an optional picture, its name with its badges, the actions on it,
 * and its facts as `[label, value]` pairs. A record not loaded in the list (a shared link) shows only what it has.
 */
export default function RecordSummary({ leading = null, title, badges = null, actions = null, facts = [], children = null }) {
  return h('div', { className: styles.summary },
    h('header', { className: styles.head },
      leading,
      h('div', { className: styles.name },
        h('h2', { className: styles.title }, title),
        badges ? h('span', { className: styles.badges }, badges) : null),
      actions ? h('div', { className: styles.actions }, actions) : null),
    facts.length > 0
      ? h('dl', { className: styles.facts }, facts.map(([label, value]) => h('div', { key: label, className: styles.fact },
        h('dt', null, label),
        h('dd', null, value))))
      : null,
    children);
}
