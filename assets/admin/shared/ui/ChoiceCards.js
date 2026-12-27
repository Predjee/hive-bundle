import React from 'react';
import fieldStyles from './field.scss';
import Icon from './Icon';
import { ICONS } from './icons';
import styles from './ChoiceCards.scss';

const h = React.createElement;

/**
 * Native radio buttons, so arrow keys move between them.
 *
 * @param {{name: string, legend: string, hideLegend?: boolean, value: *, choices: Array<{value: *, label: string, help?: string, icon?: string}>}} props
 */
export default function ChoiceCards({ name, legend, hideLegend = false, value, choices, disabled = false, describedBy, onChange }) {
  return h('fieldset', { className: styles.choices, 'aria-describedby': describedBy, 'aria-label': hideLegend ? legend : undefined },
    hideLegend ? null : h('legend', { className: fieldStyles.label }, legend),
    choices.map((choice) => h('label', { key: String(choice.value), className: styles.choice },
      h('input', {
        type: 'radio',
        name,
        value: String(choice.value),
        checked: String(value) === String(choice.value),
        disabled,
        onChange: () => onChange(choice.value),
      }),
      ICONS[choice.icon] ? h('span', { className: styles.icon }, h(Icon, { name: choice.icon, size: 20 })) : null,
      h('span', { className: styles.check }, h(Icon, { name: 'check', size: 14 })),
      h('strong', { className: styles.label }, choice.label),
      choice.help ? h('span', { className: styles.help }, choice.help) : null)));
}
