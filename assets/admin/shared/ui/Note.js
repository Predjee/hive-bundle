import React from 'react';
import styles from './Note.scss';

const h = React.createElement;

/** `info` explains, `attention` asks the editor to act. */
export default function Note({ tone = 'info', id, children }) {
  return h('div', { id, role: 'note', className: `${styles.note} ${styles[tone]}` }, children);
}
