import React, { useEffect, useState } from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Dialog, FieldLabel, PillChoices, TextInput } from '../shared/ui';
import ExportFilterRules from './ExportFilterRules';
import { emptyFilter, exportQuery, isComplete } from './exportQuery';
import classes from './ExportDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.export.${key}`, parameters);

const ID = 'hive-export';

function TextField({ id, label, type, value, invalid = false, error = null, onChange }) {
  return h('div', null,
    h(FieldLabel, { htmlFor: id }, label),
    h(TextInput, {
      id,
      type,
      value,
      'aria-invalid': invalid ? 'true' : undefined,
      'aria-describedby': error ? `${id}-error` : undefined,
      onChange: (event) => onChange(event.target.value),
    }),
    error ? h('p', { id: `${id}-error`, className: classes.error }, error) : null);
}

/** The format and statuses start at what the server offers for this form. */
function useExportOptions(formId, open, onLoaded) {
  const [options, setOptions] = useState(null);
  const [error, setError] = useState(null);
  useEffect(() => {
    if (!open || options) {
      return;
    }
    fetch(`/admin/api/hive/forms/${formId}/export-options`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then((response) => (response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`))))
      .then((data) => {
        setOptions(data);
        onLoaded(data);
      })
      .catch((e) => setError(`${t('options_error')} (${e.message})`));
  }, [open, options, formId]);

  return { options, error };
}

function useExportSettings() {
  const [format, setFormat] = useState('xlsx');
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');
  const [statuses, setStatuses] = useState([]);
  const [minTotal, setMinTotal] = useState('');
  const [maxTotal, setMaxTotal] = useState('');
  const [filters, setFilters] = useState([]);

  return {
    values: { format, from, to, statuses, minTotal, maxTotal, filters },
    set: { format: setFormat, from: setFrom, to: setTo, statuses: setStatuses, minTotal: setMinTotal, maxTotal: setMaxTotal, filters: setFilters },
  };
}

function ExportSettings({ options, values, set, periodValid }) {
  return h('div', { className: classes.body },
    h(PillChoices, {
      name: `${ID}-format`,
      legend: t('format'),
      value: values.format,
      choices: options.formats.map((value) => ({ value, label: t(`format_${value}`) })),
      onChange: set.format,
    }),
    h('div', null,
      h(PillChoices, {
        name: `${ID}-status`,
        legend: t('status'),
        multiple: true,
        value: values.statuses,
        choices: options.statuses.map((status) => ({ value: status.value, label: status.label })),
        onChange: set.statuses,
      }),
      values.statuses.length === 0 ? h('p', { className: classes.hint }, t('all_statuses')) : null),
    h('div', { className: classes.pair },
      h(TextField, { id: `${ID}-from`, label: t('from'), type: 'date', value: values.from, onChange: set.from }),
      h(TextField, { id: `${ID}-to`, label: t('to'), type: 'date', value: values.to, invalid: !periodValid, error: periodValid ? null : t('period_invalid'), onChange: set.to })),
    options.hasPayment
      ? h('div', { className: classes.pair },
        h(TextField, { id: `${ID}-min`, label: t('min_total', { currency: options.currency }), type: 'number', value: values.minTotal, onChange: set.minTotal }),
        h(TextField, { id: `${ID}-max`, label: t('max_total', { currency: options.currency }), type: 'number', value: values.maxTotal, onChange: set.maxTotal }))
      : null,
    h('fieldset', { className: classes.group, 'aria-describedby': `${ID}-answers-hint` },
      h(FieldLabel, { as: 'legend' }, t('answers')),
      h('p', { id: `${ID}-answers-hint`, className: `${classes.hint} ${classes.answersHint}` }, t('answers_hint')),
      values.filters.length > 0 ? h(ExportFilterRules, { idPrefix: ID, fields: options.fields ?? [], filters: values.filters, onChange: set.filters }) : null,
      h(Button, { variant: 'ghost', small: true, icon: 'plus', onClick: () => set.filters([...values.filters, emptyFilter()]) }, t('add_filter'))));
}

export default function ExportDialog({ formId, open, loading, onCancel, onConfirm }) {
  const { values, set } = useExportSettings();
  const { options, error } = useExportOptions(formId, open, (data) => {
    set.format(data.formats[0]);
    set.statuses(data.defaultStatuses);
  });
  // ISO dates compare as text; an end before the start would export nothing.
  const periodValid = values.from === '' || values.to === '' || values.from <= values.to;
  const body = !options
    ? (error ? h('p', { role: 'alert', className: classes.error }, error) : h(Loader))
    : h(ExportSettings, { options, values, set, periodValid });

  return h(
    Dialog,
    {
      cancelText: translate('sulu_admin.cancel'),
      confirmDisabled: !options || !values.filters.every(isComplete) || !periodValid,
      confirmLoading: loading,
      confirmText: t('download'),
      onCancel,
      onConfirm: () => onConfirm(values.format, exportQuery(values)),
      open,
      size: 'large',
      title: t('dialog_title'),
      describedByContent: false,
    },
    body,
  );
}
