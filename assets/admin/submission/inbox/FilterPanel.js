import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { FilterPeriod, FilterPills, FilterPopover } from '../../shared/workspace';
import {
  NO_FILTERS, isFiltering, toggleAnswer, withHandled, withPeriod, withWhen,
} from './inboxFilterState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.filter.${key}`, parameters);

/**
 * A pill applies at once; typed dates apply once the editor pauses.
 *
 * @param {{filters: object, questions: Array<{key: string, label: string, options: Array<{value: string, label: string}>}>,
 *   followUp: boolean, activeCount: number, onChange: function(object), onChangeLater: function(object)}} props
 */
export default function FilterPanel({ filters, questions, followUp, activeCount, onChange, onChangeLater }) {
  return h(FilterPopover, { title: t('title'), activeCount, filtering: isFiltering(filters), onClear: () => onChange(NO_FILTERS) },
    h(FilterPills, {
      legend: t('when'),
      type: 'radio',
      name: 'hive-filter-when',
      options: ['any', 'today', 'week', 'period'].map((value) => ({ value, label: t(`when_${value}`) })),
      isChecked: (value) => filters.when === value,
      onToggle: (value) => onChange(withWhen(filters, value)),
    }),
    filters.when === 'period'
      ? h(FilterPeriod, { idPrefix: 'hive-filter', from: filters.from, to: filters.to, onChange: (from, to) => onChangeLater(withPeriod(filters, from, to)) })
      : null,
    followUp
      ? h(FilterPills, {
        legend: t('handled'),
        type: 'radio',
        name: 'hive-filter-handled',
        options: ['either', 'yes', 'no'].map((value) => ({ value, label: t(`handled_choice_${value}`) })),
        isChecked: (value) => filters.handled === value,
        onToggle: (value) => onChange(withHandled(filters, value)),
      })
      : null,
    questions.map((question) => h(FilterPills, {
      key: question.key,
      legend: question.label,
      type: 'checkbox',
      name: `hive-filter-${question.key}`,
      options: question.options,
      isChecked: (value) => (filters.answers[question.key] ?? []).includes(value),
      onToggle: (value) => onChange(toggleAnswer(filters, question.key, value)),
    })));
}
