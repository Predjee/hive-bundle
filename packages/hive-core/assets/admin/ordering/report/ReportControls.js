import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { FieldLabel, PillChoices, Select, TextInput } from '../../shared/ui';
import styles from './SalesReport.scss';
import { CUSTOM, PERIODS } from './salesPeriods.js';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.sales_report.${key}`, parameters);

const BASES = ['paid', 'placed'];

/** The period and the day an order counts on. */
export default function ReportControls({ preset, basis, from, until, onChange }) {
  const date = (name, value, limits) => h('div', { className: styles.control },
    h(FieldLabel, { htmlFor: `sales-report-${name}` }, t(name)),
    h(TextInput, { id: `sales-report-${name}`, type: 'date', value, ...limits, onChange: (event) => onChange({ [name]: event.target.value, preset: CUSTOM }) }));

  return h('div', { className: styles.controls },
    h('div', { className: styles.control },
      h(FieldLabel, { htmlFor: 'sales-report-period' }, t('period')),
      h(Select, {
        id: 'sales-report-period',
        value: preset,
        items: [...PERIODS, CUSTOM].map((key) => ({ value: key, label: t(`periods.${key}`) })),
        onChange: (key) => onChange({ preset: key }),
      })),
    date('from', from, { max: until || undefined }),
    date('until', until, { min: from || undefined }),
    h(PillChoices, {
      name: 'sales-report-basis',
      legend: t('basis'),
      value: basis,
      choices: BASES.map((key) => ({ value: key, label: t(`bases.${key}`) })),
      onChange: (key) => onChange({ basis: key }),
    }));
}
