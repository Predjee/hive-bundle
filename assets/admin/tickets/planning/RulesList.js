import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { dateText } from '../../shared/moments';
import { Button, classNames, formatDecimalMoney } from '../../shared/ui';
import { weekdays } from '../event/timesModel';
import tickets from '../Tickets.scss';
import styles from './Planning.scss';
import { inOrder, isAllDay, isShort, linesOf } from './planModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

function daysText(chosen, names) {
  if (chosen.length === 7) {
    return t('every_day');
  }
  const isRow = chosen.length > 2 && chosen.every((day, index) => index === 0 || day === chosen[index - 1] + 1);
  const name = (day) => names[day - 1].label;

  return isRow ? `${name(chosen[0])} – ${name(chosen[chosen.length - 1])}` : chosen.map(name).join(', ');
}

function lineText(line, names, currency) {
  const hours = isAllDay(line) ? translate('yiggle_hive.tickets.event.times_all_day') : `${line.starts} – ${line.ends}`;

  return [`${daysText(line.weekdays, names)}: ${hours}`, line.minutes !== null && t('every', { minutes: line.minutes }), line.surcharge > 0 && `+ ${formatDecimalMoney(line.surcharge, currency, interfaceLocale())}`].filter(Boolean).join(', ');
}

/** What goes before what: from one day to the usual week. */
export default function RulesList({ rules, currency, onChange, onRemove, onAdd }) {
  const locale = interfaceLocale();
  const names = weekdays(locale);

  return h('section', { className: styles.rules },
    h('h3', { className: styles.title }, t('order')),
    h('p', { className: tickets.sub }, t('order_text')),
    h('ol', { className: tickets.list }, inOrder(rules).map((rule) => h('li', { key: rule.id, className: classNames(styles.rule, rule.usual ? styles.usual : rule.hours.length === 0 ? styles.closed : isShort(rule) ? styles.short : styles.period) },
      h('strong', null, rule.usual ? t('usual') : rule.name),
      (rule.from || rule.until) && h('span', null, rule.from === rule.until ? dateText(rule.from, locale) : `${rule.from ? dateText(rule.from, locale) : ''} – ${rule.until ? dateText(rule.until, locale) : ''}`),
      rule.hours.length === 0 ? h('span', null, t('closed')) : linesOf(rule.hours).map((line) => h('span', { key: lineText(line, names, currency) }, lineText(line, names, currency))),
      h('span', { className: styles.presses },
        h(Button, { small: true, icon: 'pen', onClick: () => onChange(rule) }, t('change')),
        !rule.usual && h(Button, { small: true, iconOnly: true, icon: 'trash', onClick: () => onRemove(rule) }, t('remove', { name: rule.name })))))),
    h(Button, { icon: 'plus', onClick: onAdd }, t('add')));
}
