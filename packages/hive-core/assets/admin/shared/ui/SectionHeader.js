import React from 'react';
import { classNames } from './components';
import styles from './SectionHeader.scss';

const h = React.createElement;

/** `id` labels the surrounding section. */
export default function SectionHeader({ id, title, help }) {
  const heading = h('h4', { id, className: classNames(styles.heading, help && styles.withHelp) }, title);

  return help ? h(React.Fragment, null, heading, h('p', { className: styles.help }, help)) : heading;
}
