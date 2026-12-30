import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { classNames, formatDecimalMoney } from '../../shared/ui';
import styles from './Planning.scss';
import { daysOf, hoursOn, isAllDay, isCrowded, otherTimes, savedTime, timesOf } from './planModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

const named = (day, options) => new Intl.DateTimeFormat(interfaceLocale(), { timeZone: 'UTC', ...options }).format(new Date(`${day}T00:00:00Z`));

const hoursText = (time) => (isAllDay(time) ? translate('yiggle_hive.tickets.event.times_all_day') : `${time.starts} – ${time.ends}`);

/** One time: to open when somebody can have a ticket for it already. */
function Block({ time, saved, currency, onOpen }) {
  const places = saved === null ? time.places : saved.places;
  const surcharge = saved === null ? time.surcharge : saved.surcharge;
  const lines = [
    saved?.calledOff ? translate('yiggle_hive.tickets.called_off') : saved?.closed ? t('not_offered') : null,
    saved !== null && saved.taken > 0 ? (places === null ? t('taken', { taken: saved.taken }) : t('taken_of', { taken: saved.taken, places })) : places !== null && t('places', { places }),
    saved !== null && !saved.calledOff && isCrowded(saved) && t('crowd_full'),
    surcharge > 0 && `+ ${formatDecimalMoney(surcharge, currency, interfaceLocale())}`,
  ].filter(Boolean);
  const content = [h('strong', { key: 'hours' }, hoursText(time)), ...lines.map((line) => h('span', { key: line }, line))];
  const className = classNames(styles.block, surcharge > 0 && styles.busy, (saved?.closed || saved?.calledOff) && styles.off);

  return saved === null ? h('div', { className }, content) : h('button', { type: 'button', className, onClick: () => onOpen(saved) }, content);
}

/** The seven days of a week with the times people can choose. */
export default function WeekGrid({ rules, monday, times, currency, onOpen }) {
  return h('div', { className: styles.scroll }, h('ol', { className: styles.grid }, daysOf(monday).map((day) => {
    const planned = hoursOn(rules, day).flatMap(timesOf);
    const others = otherTimes(times, day, planned).map((saved) => ({ saved, starts: saved.from.slice(11, 16), ends: saved.until.slice(11, 16) }));
    const all = [...planned.map((time) => ({ ...time, saved: savedTime(times, day, time) })), ...others].sort((one, other) => (one.starts < other.starts ? -1 : 1));

    return h('li', { key: day, className: styles.day },
      h('div', { className: styles.date }, h('strong', null, named(day, { weekday: 'short' })), h('span', null, named(day, { day: 'numeric', month: 'short' }))),
      all.length === 0
        ? h('p', { className: styles.shut }, t('closed'))
        : all.map(({ saved, ...time }) => h(Block, { key: `${time.starts} ${time.ends} ${saved?.id ?? ''}`, time, saved, currency, onOpen })));
  })));
}
