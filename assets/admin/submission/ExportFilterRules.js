import React, { useMemo } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { VALUE_INPUT } from '../form/conditionSources';
import { Button, PillChoices, Select, SentenceRow, TextInput } from '../shared/ui';
import { stepsOf } from './exportQuery';
import classes from './ExportDialog.scss';

const h = React.createElement;
const tc = (key) => translate(`yiggle_hive.form.condition.${key}`);

// Long labels, such as a full question, would stretch the dropdown beyond the screen.
const short = (label) => (label.length > 70 ? `${label.slice(0, 69)}…` : label);

// The same value kinds rule as the builder.
function ValueInput({ id, field, filter, onChange }) {
  const input = VALUE_INPUT[filter.operator];
  if (!field || !input) {
    return null;
  }

  const options = field.options.map((option) => ({
    value: option.value,
    label: short(option.label || (field.values === 'yes_no' ? tc(option.value === '1' ? 'yes' : 'no') : option.value)),
  }));

  if (options.length > 0 && input === 'multiple') {
    return h(PillChoices, {
      name: id,
      legend: tc('part_value'),
      hideLegend: true,
      multiple: true,
      value: Array.isArray(filter.value) ? filter.value : [],
      choices: options,
      onChange,
    });
  }
  if (options.length > 0) {
    return h(Select, { shape: 'pill', 'aria-label': tc('part_value'), placeholder: tc('choose_value'), value: filter.value, items: options, onChange });
  }

  const type = field.values === 'number' ? 'number' : field.values === 'date' ? 'date' : 'text';
  const toValue = (value) =>
    input === 'multiple' ? String(value ?? '').split(',').map((part) => part.trim()).filter(Boolean) : value;

  return h(TextInput, {
    type,
    pill: true,
    className: classes.value,
    'aria-label': tc('part_value'),
    placeholder: tc(input === 'multiple' ? 'choose_values' : 'choose_value'),
    value: Array.isArray(filter.value) ? filter.value.join(', ') : filter.value ?? '',
    onChange: (event) => onChange(toValue(event.target.value)),
  });
}

function FilterRule({ id, filter, field, fieldItems, onField, onOperator, onValue, onRemove }) {
  return h('li', { className: classes.rule },
    h(SentenceRow, null,
      h(Select, { shape: 'pill', 'aria-label': tc('part_field'), placeholder: tc('choose_field'), value: filter.key, items: fieldItems, onChange: onField }),
      h(Select, {
        shape: 'pill',
        'aria-label': tc('part_operator'),
        placeholder: tc('choose_operator'),
        disabled: !field,
        value: filter.operator,
        items: (field?.operators ?? []).map((operator) => ({ value: operator, label: tc(`operator.${operator}`) })),
        onChange: onOperator,
      }),
      h(ValueInput, { id, field, filter, onChange: onValue }),
      h('span', { className: classes.remove },
        h(Button, { variant: 'ghost', small: true, iconOnly: true, icon: 'trash', onClick: onRemove }, tc('remove_rule')))));
}

/** Sentences of field, operator and value, offering only the operators and values that fit the field. */
export default function ExportFilterRules({ idPrefix, fields, filters, onChange }) {
  const fieldsByKey = useMemo(() => new Map(fields.map((field) => [field.key, field])), [fields]);
  const fieldItems = useMemo(() => stepsOf(fields).map((step, stepIndex) => ({
    label: `${tc('step')} ${stepIndex + 1}${step.title ? `: ${step.title}` : ''}`,
    options: step.fields.map((option) => ({ value: option.key, label: short(option.label) })),
  })), [fields]);
  const change = (index, changes) => onChange(filters.map((filter, i) => (i === index ? { ...filter, ...changes } : filter)));
  const keepsValue = (filter, operator) => VALUE_INPUT[operator] && VALUE_INPUT[operator] === VALUE_INPUT[filter.operator];

  return h('ul', { className: classes.rules }, filters.map((filter, index) => h(FilterRule, {
    key: index,
    id: `${idPrefix}-filter-${index}`,
    filter,
    field: fieldsByKey.get(filter.key),
    fieldItems,
    onField: (key) => change(index, { key, operator: fieldsByKey.get(key)?.operators[0] ?? null, value: null }),
    onOperator: (operator) => change(index, { operator, value: keepsValue(filter, operator) ? filter.value : null }),
    onValue: (value) => change(index, { value }),
    onRemove: () => onChange(filters.filter((_, i) => i !== index)),
  })));
}
