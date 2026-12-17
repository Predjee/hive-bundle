import React from 'react';
import Switch from './Switch';
import styles from './SwitchRow.scss';

const h = React.createElement;

/** Clicking the label toggles too. */
export default function SwitchRow({ id, label, checked, disabled = false, describedBy, onChange }) {
  const labelId = `${id}-label`;

  return h('div', { className: styles.row },
    h('span', { id: labelId, className: styles.label, onClick: () => !disabled && onChange(!checked) }, label),
    h(Switch, { id, checked, disabled, labelId, describedBy, onChange }));
}
