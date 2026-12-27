import React, { useRef } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Icon, Popover } from '../ui';
import { useRoomAbove } from '../ui/inView';
import styles from './WorkspaceFilter.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.workspace.filter.${key}`, parameters);

/** A titled group of filter controls. */
export function FilterGroup({ legend, children }) {
  return h('fieldset', { className: styles.group },
    h('legend', { className: styles.legend }, legend),
    children);
}

/**
 * Native inputs, so arrow keys, space and screen readers work as in any radio group or checkbox list; a tick marks
 * chosen ones besides colour.
 */
export function FilterPills({ legend, type, name, options, isChecked, onToggle }) {
  return h(FilterGroup, { legend },
    h('div', { className: styles.pills },
      options.map((option) => {
        const checked = isChecked(option.value);

        return h('label', { key: option.value, className: styles.pill },
          h('input', {
            type,
            name,
            value: option.value,
            checked,
            onChange: () => onToggle(option.value),
          }),
          checked ? h(Icon, { name: 'check', size: 14 }) : null,
          h('span', null, option.label));
      })));
}

function FilterDate({ id, label, value, min, max, onChange }) {
  return h('label', { htmlFor: id, className: styles.date },
    h('span', null, label),
    h('input', { id, type: 'date', value, min, max, className: styles.input, onChange: (event) => onChange(event.target.value) }));
}

/** Two dates, both ends included; either may stay empty. */
export function FilterPeriod({ idPrefix, from, to, onChange }) {
  return h('div', { className: styles.period },
    h(FilterDate, { id: `${idPrefix}-from`, label: t('from'), value: from, max: to || undefined, onChange: (value) => onChange(value, to) }),
    h(FilterDate, { id: `${idPrefix}-to`, label: t('to'), value: to, min: from || undefined, onChange: (value) => onChange(from, value) }));
}

function FilterActions({ filtering, onClear, onDone }) {
  const bar = useRef(null);
  useRoomAbove(bar);

  return h('div', { ref: bar, className: styles.actions },
    filtering ? h(Button, { variant: 'ghost', small: true, onClick: onClear }, t('clear')) : null,
    h(Button, { variant: 'primary', small: true, onClick: onDone }, t('done')));
}

/**
 * The Filter button of a workspace and its panel around the filter groups. *Clear filters* shows
 * while something is filtered.
 */
export function FilterPopover({ title, activeCount, filtering, onClear, children }) {
  const label = activeCount > 0 ? t('button_count', { count: activeCount }) : t('button');

  return h(Popover, { label, icon: 'filter', title, align: 'end', wide: true, variant: activeCount > 0 ? 'primary' : 'secondary' }, ({ close }) => h('div', { className: styles.filter },
    children,
    h(FilterActions, { filtering, onClear, onDone: () => close() })));
}
