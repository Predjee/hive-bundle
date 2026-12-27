import React from 'react';
import styles from './Switch.scss';

const h = React.createElement;

/**
 * The label is a separate element, named by `labelId`, so the text can carry help below it; clicking the label toggles
 * too.
 */
export default function Switch({ id, checked, disabled = false, labelId, describedBy, onChange }) {
  return h('button', {
    id,
    type: 'button',
    role: 'switch',
    className: styles.switch,
    'aria-checked': checked ? 'true' : 'false',
    'aria-labelledby': labelId,
    'aria-describedby': describedBy,
    disabled,
    onClick: () => onChange(!checked),
  });
}
