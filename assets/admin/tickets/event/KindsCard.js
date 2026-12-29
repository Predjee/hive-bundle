import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { Button, Card, FieldLabel, Hint, MoneyInput, SectionHeader, Select, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { numberOf, openingOf, OPENING_KEYS, timesOf, withOpening, withTimes } from './eventModel';
import ProductsField from './ProductsField';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const OPENINGS = {
  not: 'yiggle_hive.tickets.event.opens_not',
  once: 'yiggle_hive.tickets.event.opens_once',
  daily: 'yiggle_hive.tickets.event.opens_daily',
  always: 'yiggle_hive.tickets.event.opens_always',
  times: 'yiggle_hive.tickets.event.opens_times',
  daily_times: 'yiggle_hive.tickets.event.opens_daily_times',
};

function Opening({ id, kind, part, onChange }) {
  const opening = openingOf(kind, part);

  return h('div', { className: styles.opening },
    h(FieldLabel, { htmlFor: id }, part.name || t('part_name')),
    h(Select, { id, value: opening, items: OPENING_KEYS.map((key) => ({ value: key, label: translate(OPENINGS[key]) })), onChange: (key) => onChange(withOpening(kind, part, key)) }),
    ['times', 'daily_times'].includes(opening) && h(TextInput, { type: 'number', min: 1, className: styles.count, 'aria-label': t('opens_number', { name: part.name }), value: timesOf(kind, part), onChange: ({ target }) => onChange(withTimes(kind, part, numberOf(target.value))) }));
}

function Kind({ event, kind, currency, hasShop, onChange, onRemove }) {
  const id = `hive-kind-${kind.id}`;
  const change = (values) => onChange(kind.id, values);

  return h('li', { className: styles.record },
    h('div', { className: styles.fields },
      h('div', { className: styles.field },
        h(FieldLabel, { htmlFor: `${id}-name` }, t('kind_name')),
        h(TextInput, { id: `${id}-name`, value: kind.name, maxLength: 190, autoFocus: kind.name === '', onChange: ({ target }) => change({ name: target.value }) })),
      h('div', { className: styles.field },
        h(FieldLabel, { htmlFor: `${id}-price` }, t('kind_price')),
        h(MoneyInput, { id: `${id}-price`, value: kind.price ?? undefined, currency, locale: interfaceLocale(), onChange: (price) => change({ price: price ?? null }) })),
      h('div', { className: styles.field },
        h(FieldLabel, { htmlFor: `${id}-places` }, t('kind_places')),
        h(TextInput, { id: `${id}-places`, type: 'number', min: 0, value: kind.places ?? '', 'aria-describedby': `${id}-places-hint`, onChange: ({ target }) => change({ places: numberOf(target.value) }) }),
        h(Hint, { id: `${id}-places-hint` }, [kind.taken > 0 && t('kind_taken', { count: kind.taken }), t('kind_places_text')].filter(Boolean).join('. ')))),
    h('fieldset', { className: styles.openings },
      h('legend', null, t('opens')),
      event.parts.map((part) => h(Opening, { key: part.id, id: `${id}-opens-${part.id}`, kind, part, onChange: (access) => change({ access }) }))),
    h('details', null,
      h('summary', { className: styles.summary }, t('more')),
      h('div', { className: styles.fields },
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: `${id}-days` }, t('kind_days')),
          h(TextInput, { id: `${id}-days`, type: 'number', min: 1, value: kind.daysValid ?? '', 'aria-describedby': `${id}-days-hint`, onChange: ({ target }) => change({ daysValid: numberOf(target.value) }) }),
          h(Hint, { id: `${id}-days-hint` }, t('kind_days_text'))),
        h('div', { className: styles.field },
          h(SwitchRow, { id: `${id}-extra`, label: t('kind_extra'), describedBy: `${id}-extra-hint`, checked: kind.extra, onChange: (extra) => change({ extra }) }),
          h(Hint, { id: `${id}-extra-hint` }, t('kind_extra_text'))),
        h('div', { className: styles.field },
          h(SwitchRow, { id: `${id}-sale`, label: t('kind_on_sale'), describedBy: `${id}-sale-hint`, checked: kind.onSale, onChange: (onSale) => change({ onSale }) }),
          h(Hint, { id: `${id}-sale-hint` }, t('kind_on_sale_text')))),
      hasShop && h(ProductsField, { id: `${id}-products`, skus: kind.skus, onChange: (skus) => change({ skus }) })),
    event.kinds.length > 1 && !kind.inUse && h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: () => onRemove(kind.id) }, t('kind_remove', { name: kind.name })));
}

/** The tickets there are, each with what it opens. */
export default function KindsCard({ event, onAdd, ...rest }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('kinds'), help: t('kinds_text') }),
    h('ul', { className: styles.records }, event.kinds.map((kind) => h(Kind, { key: kind.id, event, kind, ...rest }))),
    h(Button, { icon: 'plus', onClick: () => onAdd() }, t('kind_add')));
}
