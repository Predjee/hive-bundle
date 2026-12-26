import React, { useEffect, useRef } from 'react';
import { DatePicker } from 'sulu-admin-bundle/components';
import { momentOf } from '../shared/moments';
import { Button, Select, TextInput } from '../shared/ui';
import classes from './TaxRatesField.scss';
import { isoDate, isValidStartDate, suggestedRate, toPpm } from './taxRates';
import { categoryLabel, t } from './taxRateText';

const h = React.createElement;
const TYPE_ID = 'hive-tax-rate-type';

const RateInput = React.forwardRef(function RateInput({ value, valid, onChange }, ref) {
  return h('label', { className: classes.label }, t('rate'),
    h('span', { className: classes.percent },
      h(TextInput, {
        ref,
        className: classes.rateInput,
        inputMode: 'decimal',
        autoComplete: 'off',
        value,
        'aria-invalid': valid ? undefined : 'true',
        onChange: (event) => onChange(event.target.value),
      }),
      h('span', { 'aria-hidden': 'true' }, '%')));
});

/** A new rate: its type, percentage and start date, checked here before `onAdd` sends it. */
export default function TaxRateForm({ draft, types, error, adding, onChange, onInvalid, onAdd, onClose }) {
  const rateInput = useRef(null);
  useEffect(() => document.getElementById(TYPE_ID)?.focus(), []);

  const add = () => {
    if (toPpm(draft.rate) === null) {
      onInvalid({ property: 'rate', message: t('invalid_rate') });
      rateInput.current?.focus();
      return;
    }
    if (!isValidStartDate(draft.validFrom, new Date())) {
      onInvalid({ property: 'validFrom', message: t('invalid_date') });
      return;
    }
    onAdd();
  };
  // Enter in a field adds the rate instead of saving the surrounding shop settings form; Escape closes the form.
  // Only typed fields: the type dropdown handles its own keys.
  const onKeyDown = (event) => {
    if (event.target.tagName === 'INPUT' && (event.key === 'Enter' || event.key === 'Escape')) {
      event.preventDefault();
      (event.key === 'Enter' ? add : onClose)();
    }
  };
  const valid = (property) => error?.property !== property;

  return h('fieldset', { className: classes.form, onKeyDown },
    h('legend', { className: classes.legend }, t('add_title')),
    h('p', { className: classes.note }, t('add_note')),
    h('div', { className: classes.row },
      h('label', { className: classes.label }, t('type'),
        h('span', { className: classes.type },
          h(Select, {
            id: TYPE_ID,
            value: draft.category,
            items: types.map(({ category }) => ({ value: category, label: categoryLabel(category) })),
            onChange: (category) => onChange({ ...draft, category, rate: suggestedRate(types, category) }),
          }))),
      h(RateInput, { ref: rateInput, value: draft.rate, valid: valid('rate'), onChange: (rate) => onChange({ ...draft, rate }) }),
      h('label', { className: classes.label }, t('start'),
        h('span', { className: classes.date },
          h(DatePicker, {
            value: draft.validFrom === '' ? null : momentOf(draft.validFrom),
            valid: valid('validFrom'),
            onChange: (date) => onChange({ ...draft, validFrom: date ? isoDate(date) : '' }),
          }))),
      h('div', { className: classes.actions },
        h(Button, { variant: 'primary', disabled: adding, 'aria-busy': adding ? 'true' : undefined, onClick: add }, t('add')),
        h(Button, { onClick: onClose }, t('cancel')))),
    error ? h('p', { role: 'alert', className: classes.error }, error.message) : null);
}
