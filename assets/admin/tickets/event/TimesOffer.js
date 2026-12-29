import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, FieldLabel, Hint, SectionHeader, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { numberOf } from './eventModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const number = (id, label, hint, value, onChange) => h('div', { className: styles.field },
  h(FieldLabel, { htmlFor: id }, label),
  h(TextInput, { id, type: 'number', min: 0, value: value ?? '', 'aria-describedby': `${id}-hint`, onChange: ({ target }) => onChange(numberOf(target.value)) }),
  h(Hint, { id: `${id}-hint` }, hint));

/** How far ahead people choose a time, and until when they change it. The times themselves are in the planning. */
export default function TimesOffer({ event, isSaved, onOffer }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('times'), help: isSaved ? t('times_text') : t('times_first') }),
    h('div', { className: styles.fields },
      number('hive-event-ahead', t('days_ahead'), t('days_ahead_text'), event.daysAhead, (daysAhead) => onOffer({ daysAhead })),
      number('hive-event-change', t('change_hours'), t('change_hours_text'), event.changeHours, (changeHours) => onOffer({ changeHours }))));
}
