import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { dateText } from '../../shared/moments';
import { Button, classNames } from '../../shared/ui';
import styles from './Planning.scss';
import { addDays, weekOf, weeksFrom } from './planModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

/** Half a year at a glance: which weeks are as usual, which are not, and which are closed. */
const WEEKS = 26;

const KINDS = { usual: 'yiggle_hive.tickets.plan.usual', period: 'yiggle_hive.tickets.plan.period', short: 'yiggle_hive.tickets.plan.short', closed: 'yiggle_hive.tickets.plan.closed' };

export default function YearStrip({ rules, first, chosen, onChoose, onMove }) {
  const locale = interfaceLocale();
  const last = addDays(first, 7 * WEEKS - 1);

  return h('section', { className: styles.strip },
    h('div', { className: styles.head },
      h('h3', { className: styles.title }, t('between', { from: dateText(first, locale), until: dateText(last, locale) })),
      h('span', { className: styles.presses },
        h(Button, { small: true, iconOnly: true, icon: 'chevronLeft', onClick: () => onMove(addDays(first, -7 * WEEKS)) }, t('earlier')),
        h(Button, { small: true, iconOnly: true, icon: 'chevronRight', onClick: () => onMove(addDays(first, 7 * WEEKS)) }, t('later')))),
    h('div', { className: styles.weeks }, weeksFrom(first, WEEKS).map((monday) => {
      const { number, kind, rule } = weekOf(rules, monday);

      return h('button', {
        key: monday,
        type: 'button',
        className: classNames(styles.week, styles[kind]),
        'aria-pressed': monday === chosen ? 'true' : 'false',
        'aria-label': [t('week', { number }), dateText(monday, locale), rule?.name || translate(KINDS[kind])].join(', '),
        title: rule?.name || translate(KINDS[kind]),
        onClick: () => onChoose(monday),
      }, number);
    })),
    h('p', { className: styles.legend }, Object.entries(KINDS).map(([kind, label]) => h('span', { key: kind }, h('i', { className: classNames(styles.swatch, styles[kind]), 'aria-hidden': true }), translate(label)))));
}
