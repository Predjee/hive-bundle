import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterPills, FilterPopover } from '../../shared/workspace';
import { NO_FILTERS, isFiltering, toggleOption } from './productListState';

const h = React.createElement;

/** One group of pills per thing to filter on; a ticked pill applies at once. */
export default function ProductFilters({ filters, groups, activeCount, onChange }) {
  return h(FilterPopover, {
    title: translate('yiggle_hive.catalog.product.filter_title'),
    activeCount,
    filtering: isFiltering(filters),
    onClear: () => onChange(NO_FILTERS),
  }, groups.map((group) => h(FilterPills, {
    key: group.key,
    legend: group.label,
    type: 'checkbox',
    name: `hive-product-filter-${group.key}`,
    options: group.options,
    isChecked: (value) => (filters[group.key] ?? []).includes(value),
    onToggle: (value) => onChange(toggleOption(filters, group.key, value)),
  })));
}
