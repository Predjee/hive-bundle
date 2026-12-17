import React from 'react';
import { countText } from './components';
import styles from './Chips.scss';

const h = React.createElement;

/**
 * @param {{label: string, views: Array<{id: string, label: string, count?: number}>, active: string, onSelect: function(string)}} props
 */
export default function ViewChips({ label, views, active, onSelect }) {
  return h('div', { role: 'group', 'aria-label': label, className: styles.chips },
    views.map((view) => {
      const count = countText(view.count);

      return h('button', {
        key: view.id,
        type: 'button',
        className: styles.chip,
        'aria-pressed': view.id === active ? 'true' : 'false',
        onClick: () => onSelect(view.id),
      },
      h('span', null, view.label),
      count === null ? null : h('span', { className: styles.count }, count));
    }));
}
