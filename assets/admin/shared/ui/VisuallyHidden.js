import React from 'react';
import styles from './VisuallyHidden.scss';

const h = React.createElement;

/** For a heading, label or status the layout already makes clear to the eye. */
export default function VisuallyHidden({ as = 'span', children, ...attributes }) {
  return h(as, { ...attributes, className: styles.hidden }, children);
}
