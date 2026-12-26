import React from 'react';
import { Badge, Button } from '../shared/ui';
import { interfaceDate } from '../shared/interfaceLocale';
import classes from './TaxRatesField.scss';
import { categoryLabel, t } from './taxRateText';

const h = React.createElement;

function UpcomingRate({ category, rate, editable, onRemove }) {
  return h('div', { className: classes.change },
    h('span', null, t('becomes', { rate: rate.rate, date: interfaceDate(rate.since) })),
    rate.setByYou ? h(Badge, { tone: 'neutral' }, t('set_by_you')) : null,
    editable && rate.removable
      ? h('span', { className: classes.push },
        h(Button, {
          variant: 'ghost',
          small: true,
          icon: 'trash',
          'aria-label': t('remove_label', { category: categoryLabel(category), rate: rate.rate, date: interfaceDate(rate.since) }),
          onClick: () => onRemove({ category, rate }),
        }, t('remove')))
      : null);
}

/** Per category the rate that applies today and the changes to come. */
export default function TaxRateList({ categories, editable, onRemove }) {
  if (categories.length === 0) {
    return h('p', { className: classes.empty }, t('empty'));
  }

  return h('ul', { className: classes.list }, categories.map(({ category, current, upcoming }) => h('li', { key: category, className: classes.item },
    h('div', { className: classes.line },
      h('span', { className: classes.name }, categoryLabel(category)),
      current === null
        ? h('span', { className: classes.muted }, t('none_yet'))
        : h('span', { className: classes.rate }, `${current.rate}%`),
      current?.setByYou ? h(Badge, { tone: 'neutral' }, t('set_by_you')) : null),
    upcoming.map((rate) => h(UpcomingRate, { key: `${rate.since}-${rate.id ?? 'bundled'}`, category, rate, editable, onRemove })))));
}
