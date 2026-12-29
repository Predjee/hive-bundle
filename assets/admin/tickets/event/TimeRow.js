import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { Badge, Button, FieldLabel, Hint, MoneyInput, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { minuteOf, numberOf } from './eventModel';
import { hoursText } from './timesModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

/** One time of a day: its places, what it costs more, and when it is. */
export default function TimeRow({ time, currency, onChange, onMove, onRemove, onTell }) {
  const [moved, setMoved] = useState({ from: minuteOf(time.from), until: minuteOf(time.until) });
  const id = `hive-time-${time.id}`;
  const hours = hoursText(time, interfaceLocale());
  const isMoved = moved.from !== minuteOf(time.from) || moved.until !== minuteOf(time.until);
  const field = (key, label, input) => h('div', { className: styles.field }, h(FieldLabel, { htmlFor: `${id}-${key}` }, label), input);
  const moment = (key, label) => field(key, label, h(TextInput, { id: `${id}-${key}`, type: 'datetime-local', value: moved[key], onChange: ({ target }) => setMoved({ ...moved, [key]: target.value }) }));

  return h('li', { className: styles.time },
    h('details', null,
      h('summary', null,
        h('strong', null, hours),
        time.calledOff && h(Badge, { tone: 'danger' }, translate('yiggle_hive.tickets.called_off')),
        h('span', { className: styles.sub }, time.places === null ? t('times_taken', { taken: time.taken }) : t('times_taken_of', { taken: time.taken, places: time.places }))),
      h('div', { className: styles.fields },
        field('places', t('times_places'), h(TextInput, { id: `${id}-places`, type: 'number', min: 0, value: time.places ?? '', onChange: ({ target }) => onChange({ places: numberOf(target.value) }) })),
        field('surcharge', t('times_surcharge'), h(MoneyInput, { id: `${id}-surcharge`, value: time.surcharge || undefined, currency, locale: interfaceLocale(), onChange: (surcharge) => onChange({ surcharge: surcharge ?? 0 }) })),
        moment('from', t('part_from')),
        moment('until', t('part_until'))),
      time.taken > 0 && isMoved && h(Hint, null, t('times_move_text', { count: time.taken })),
      h('p', { className: styles.presses },
        isMoved && h(Button, { small: true, onClick: () => onMove(moved) }, t('times_move')),
        time.taken > 0 && h(Button, { small: true, onClick: onTell }, t('times_tell')),
        time.taken === 0 && h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: onRemove }, t('times_remove', { time: hours })))));
}
