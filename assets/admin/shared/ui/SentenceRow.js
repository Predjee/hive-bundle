import React from 'react';
import styles from './SentenceRow.scss';

const h = React.createElement;

/** Parts wrap below each other when narrow. */
export default function SentenceRow({ children }) {
  return h('div', { className: styles.row }, children);
}
