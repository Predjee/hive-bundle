import React from 'react';
import styles from './PillChoices.scss';
import VisuallyHidden from './VisuallyHidden';

const h = React.createElement;

/**
 * The legend names the group; `hideLegend` keeps it for screen readers when a sentence already says it.
 *
 * @param {{name: string, legend: string, value: *, choices: Array<{value: *, label: string, disabled?: boolean}>}} props
 */
export default function PillChoices({ name, legend, hideLegend = false, value, choices, multiple = false, disabled = false, onChange }) {
  const chosen = (choice) => (multiple ? (Array.isArray(value) ? value : []).some((item) => Object.is(item, choice.value)) : Object.is(value, choice.value));
  const toggle = (choice) => {
    if (!multiple) {
      onChange(choice.value);

      return;
    }
    const values = Array.isArray(value) ? value : [];
    onChange(chosen(choice) ? values.filter((item) => !Object.is(item, choice.value)) : [...values, choice.value]);
  };

  return h('fieldset', { className: styles.pills, disabled },
    hideLegend ? h(VisuallyHidden, { as: 'legend' }, legend) : h('legend', { className: styles.legend }, legend),
    choices.map((choice, index) => h('label', { key: index, className: styles.pill },
      h('input', {
        type: multiple ? 'checkbox' : 'radio',
        name,
        checked: chosen(choice),
        disabled: choice.disabled,
        onChange: () => toggle(choice),
      }),
      h('span', null, choice.label))));
}
