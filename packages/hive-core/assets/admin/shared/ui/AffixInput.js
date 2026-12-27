import React from 'react';
import styles from './AffixInput.scss';
import { classNames } from './components';
import fieldStyles from './field.scss';

const h = React.createElement;

/** An input with a unit before or after it (`€`, `%`); the unit is hidden from screen readers, the label names it. */
const AffixInput = React.forwardRef(function AffixInput({ affix, after = false, ...attributes }, ref) {
  const unit = h('span', { className: styles.affix, 'aria-hidden': 'true' }, affix);

  return h('span', { className: classNames(styles.affixed, after && styles.after), style: { '--hive-affix-length': String(affix ?? '').length } },
    after ? null : unit,
    h('input', { ...attributes, ref, className: classNames(fieldStyles.input, styles.input) }),
    after ? unit : null);
});

export default AffixInput;
