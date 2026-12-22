import React from 'react';
import styles from './InheritedValue.scss';

const h = React.createElement;

/** What an empty field follows and where that is set; read with the field's description. */
export default function InheritedValue({ id, label, value, swatch }) {
  return h('p', { id, className: styles.inherited },
    swatch ? h('span', { className: styles.swatch, style: { '--hive-sample': swatch }, 'aria-hidden': 'true' }) : null,
    h('span', null, label, ' ', h('strong', { className: styles.value }, value)));
}
