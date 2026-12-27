import React from 'react';
import Button from './Button';
import Icon from './Icon';
import Popover from './Popover';
import { classNames, countText, viewMenuLabel } from './components';
import styles from './ViewMenu.scss';

const h = React.createElement;

/**
 * One button that names the active view and opens the others, each with its count; a view with nothing in it stays
 * choosable but quiet. Takes the room of one control, so the list it narrows starts right under it.
 *
 * @param {{label: string, views: Array<{id: string, label: string, count?: number}>, active: string, onSelect: function(string)}} props
 */
export default function ViewMenu({ label, views, active, onSelect }) {
  const current = views.find((view) => view.id === active) ?? views[0];

  return h(Popover, { label: viewMenuLabel(label, current), icon: 'list', menu: true }, ({ close }) => views.map((view) => {
    const count = countText(view.count);
    const chosen = view.id === current?.id;

    return h(Button, {
      key: view.id,
      variant: 'ghost',
      'aria-pressed': chosen ? 'true' : 'false',
      onClick: () => {
        close();
        onSelect(view.id);
      },
    }, h('span', { className: classNames(styles.item, view.count === 0 && !chosen && styles.empty) },
      h('span', { className: styles.mark }, chosen ? h(Icon, { name: 'check', size: 16 }) : null),
      h('span', { className: styles.label }, view.label),
      count === null ? null : h('span', { className: styles.count }, count)));
  }));
}
