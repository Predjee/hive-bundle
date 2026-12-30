import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { Button, Card, Hint, MoneyInput, SectionHeader, Select, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { againAt, numberOf, openingOf, OPENING_KEYS, timesOf, withOpening, withTimes } from './eventModel';
import KindMore from './KindMore';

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

function Opening({ kind, part, onChange }) {
  const opening = openingOf(kind, part);
  const label = t('opens_part', { ticket: kind.name || t('kind_name'), part: part.name });

  return h('td', null,
    h(Select, { value: opening, 'aria-label': label, items: OPENING_KEYS.map((key) => ({ value: key, label: translate(OPENINGS[key]) })), onChange: (key) => onChange(withOpening(kind, part, key)) }),
    ['times', 'daily_times'].includes(opening) && h(TextInput, { type: 'number', min: 1, className: styles.count, 'aria-label': t('opens_number', { name: part.name }), value: timesOf(kind, part), onChange: ({ target }) => onChange(withTimes(kind, part, numberOf(target.value))) }));
}

function Kind({ event, kind, currency, hasShop, onChange, onExtra, onRemove }) {
  const id = `hive-kind-${kind.id}`;
  const again = againAt(event, kind);
  const change = (values) => onChange(kind.id, values);

  return h('tbody', null,
    h('tr', null,
      h('th', { scope: 'row' }, h(TextInput, { id: `${id}-name`, 'aria-label': t('kind_name'), value: kind.name, maxLength: 190, autoFocus: kind.name === '', onChange: ({ target }) => change({ name: target.value }) })),
      event.parts.map((part) => h(Opening, { key: part.id, kind, part, onChange: (access) => change({ access }) })),
      h('td', { className: styles.narrow }, h(MoneyInput, { id: `${id}-price`, label: t('kind_price'), value: kind.price ?? undefined, currency, locale: interfaceLocale(), onChange: (price) => change({ price: price ?? null }) })),
      h('td', { className: styles.narrow },
        h(TextInput, { id: `${id}-places`, type: 'number', min: 0, 'aria-label': t('kind_places'), placeholder: '∞', value: kind.places ?? '', onChange: ({ target }) => change({ places: numberOf(target.value) }) }),
        kind.taken > 0 && h(Hint, null, t('kind_taken', { count: kind.taken })))),
    h('tr', { className: styles.moreOf }, h('td', { colSpan: event.parts.length + 3 },
      again.length > 0 && h(Hint, null, t('kind_again', { parts: again.map((part) => part.name).join(', ') })),
      h(KindMore, { id, kind, hasShop, change, onExtra: (extra) => onExtra(kind.id, extra) }),
      event.kinds.length > 1 && !kind.inUse && h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: () => onRemove(kind.id) }, t('kind_remove', { name: kind.name })))));
}

/** The tickets there are, each with what it opens and what it costs. */
export default function KindsCard({ event, onAdd, ...rest }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('kinds'), help: t('kinds_text') }),
    h('div', { className: styles.wide }, h('table', { className: styles.table },
      h('thead', null, h('tr', null, [t('kind_name'), ...event.parts.map((part) => part.name || t('part_name')), t('kind_price'), t('kind_places')].map((title, index) => h('th', { key: index, scope: 'col' }, title)))),
      event.kinds.map((kind) => h(Kind, { key: kind.id, event, kind, ...rest })))),
    h(Button, { icon: 'plus', onClick: () => onAdd() }, t('kind_add')));
}
