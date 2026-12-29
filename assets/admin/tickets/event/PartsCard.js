import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, FieldLabel, Hint, SectionHeader, Select, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { minuteOf, numberOf } from './eventModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const LEAVING = {
  free: 'yiggle_hive.tickets.event.leaving_free',
  return: 'yiggle_hive.tickets.event.leaving_return',
  finish: 'yiggle_hive.tickets.event.leaving_finish',
};

function Field({ id, label, hint = null, ...input }) {
  return h('div', { className: styles.field },
    h(FieldLabel, { htmlFor: id }, label),
    h(TextInput, { id, 'aria-describedby': hint ? `${id}-hint` : undefined, ...input }),
    hint && h(Hint, { id: `${id}-hint` }, hint));
}

function Part({ part, canGo, onChange, onRemove }) {
  const id = `hive-part-${part.id}`;
  const change = (values) => onChange(part.id, values);

  const hours = h(React.Fragment, null,
    h(Field, { id: `${id}-from`, label: t('part_from'), type: 'datetime-local', value: minuteOf(part.from), onChange: ({ target }) => change({ from: target.value || null }) }),
    h(Field, { id: `${id}-until`, label: t('part_until'), type: 'datetime-local', value: minuteOf(part.until), onChange: ({ target }) => change({ until: target.value || null }) }));

  return h('li', { className: styles.record },
    h('div', { className: styles.fields },
      h(Field, { id: `${id}-name`, label: t('part_name'), value: part.name, maxLength: 190, autoFocus: part.name === '', onChange: ({ target }) => change({ name: target.value }) }),
      !part.atChosenTime && hours),
    h('div', { className: styles.fields },
      h('div', { className: styles.field },
        h(SwitchRow, { id: `${id}-times`, label: t('part_times'), checked: part.atChosenTime, onChange: (atChosenTime) => change({ atChosenTime, minutesEarly: atChosenTime ? part.minutesEarly || 15 : part.minutesEarly }) })),
      part.atChosenTime && canGo && h('div', { className: styles.field },
        h(SwitchRow, { id: `${id}-own`, label: t('part_own_times'), describedBy: `${id}-own-hint`, checked: part.ownTimes, onChange: (ownTimes) => change({ ownTimes }) }),
        h(Hint, { id: `${id}-own-hint` }, t('part_own_times_text')))),
    h('details', { className: styles.more },
      h('summary', { className: styles.summary }, t('more')),
      h('div', { className: styles.fields },
        part.atChosenTime && hours,
        part.atChosenTime && h(Field, { id: `${id}-early`, label: t('part_early'), type: 'number', min: 0, value: part.minutesEarly, onChange: ({ target }) => change({ minutesEarly: numberOf(target.value) ?? 0 }) }),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: `${id}-leaving` }, t('leaving')),
          h(Select, { id: `${id}-leaving`, value: part.leaving, items: Object.entries(LEAVING).map(([value, label]) => ({ value, label: translate(label) })), onChange: (leaving) => change({ leaving }) }),
          h(Hint, null, t('leaving_text'))),
        h(Field, { id: `${id}-goal`, label: t('part_goal'), hint: t('part_goal_text'), type: 'number', min: 2, value: part.goal ?? '', onChange: ({ target }) => change({ goal: numberOf(target.value) }) })),
      canGo && !part.inUse && h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: () => onRemove(part.id) }, t('part_remove', { name: part.name }))));
}

/** What is checked by itself, such as each day of a festival. */
export default function PartsCard({ parts, onAdd, onChange, onRemove }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('parts'), help: t('parts_text') }),
    h('ul', { className: styles.records }, parts.map((part) => h(Part, { key: part.id, part, canGo: parts.length > 1, onChange, onRemove }))),
    h(Button, { icon: 'plus', onClick: () => onAdd() }, t('part_add')));
}
