import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, Icon, SectionHeader } from '../../shared/ui';
import styles from '../Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const ICONS = { once: 'ticket', days: 'calendar', daily: 'refresh', card: 'card', season: 'users', times: 'list' };

const TEXTS = {
  once: ['yiggle_hive.tickets.event.start_once', 'yiggle_hive.tickets.event.start_once_text'],
  days: ['yiggle_hive.tickets.event.start_days', 'yiggle_hive.tickets.event.start_days_text'],
  daily: ['yiggle_hive.tickets.event.start_daily', 'yiggle_hive.tickets.event.start_daily_text'],
  card: ['yiggle_hive.tickets.event.start_card', 'yiggle_hive.tickets.event.start_card_text'],
  season: ['yiggle_hive.tickets.event.start_season', 'yiggle_hive.tickets.event.start_season_text'],
  times: ['yiggle_hive.tickets.event.start_times', 'yiggle_hive.tickets.event.start_times_text'],
};

const names = () => ({ entrance: t('entrance'), ticket: t('ticket'), day: (number) => t('day', { number }), all: t('all_days'), card: t('start_card'), season: t('start_season') });

/** The usual events. Everything can be changed after. */
export default function EventStart({ onStart }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('start') }),
    h('ul', { className: styles.starts }, Object.entries(TEXTS).map(([key, [title, text]]) => h('li', { key },
      h('button', { type: 'button', className: styles.start, onClick: () => onStart(key, names()) },
        h(Icon, { name: ICONS[key], size: 22 }),
        h('strong', null, translate(title)),
        h('span', { className: styles.sub }, translate(text)))))));
}
