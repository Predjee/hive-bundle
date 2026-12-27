import React from 'react';
import styles from './Popover.scss';

const h = React.createElement;

/** A heading between the actions of a `menu` popover; the actions carry their own names for screen readers. */
export default function MenuGroup({ title }) {
  return h('p', { className: styles.group, 'aria-hidden': 'true' }, title);
}
