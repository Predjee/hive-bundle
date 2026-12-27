import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterGroup, FilterPeriod, FilterPills, FilterPopover } from '../../shared/workspace';
import { NO_FILTERS, isFiltering, toggleForm, withPeriod } from './invoiceListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoices.filter.${key}`, parameters);

/** A ticked form applies at once; typed dates apply once the editor pauses. */
export default function InvoiceFilters({ filters, forms, activeCount, onChange, onChangeLater }) {
  return h(FilterPopover, { title: t('title'), activeCount, filtering: isFiltering(filters), onClear: () => onChange(NO_FILTERS) },
    forms.length > 0
      ? h(FilterPills, {
        legend: t('form'),
        type: 'checkbox',
        name: 'hive-invoice-filter-form',
        options: forms.map((form) => ({ value: form.id, label: form.title })),
        isChecked: (id) => filters.forms.includes(id),
        onToggle: (id) => onChange(toggleForm(filters, id)),
      })
      : null,
    h(FilterGroup, { legend: t('issued') },
      h(FilterPeriod, { idPrefix: 'hive-invoice-filter', from: filters.from, to: filters.to, onChange: (from, to) => onChangeLater(withPeriod(filters, from, to)) })));
}
