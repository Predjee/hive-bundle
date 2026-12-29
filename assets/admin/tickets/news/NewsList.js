import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { momentOfToday } from '../../shared/moments';
import { Badge, Button, Card, formatMoney, SectionHeader } from '../../shared/ui';
import styles from '../Tickets.scss';
import { mayTryAgain, outcomesOf } from './newsModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.news.${key}`, parameters);

const OUTCOMES = {
  told: 'yiggle_hive.tickets.news.told',
  waiting: 'yiggle_hive.tickets.news.waiting',
  no_address: 'yiggle_hive.tickets.news.no_address',
  done: 'yiggle_hive.tickets.news.money_done',
  on_its_way: 'yiggle_hive.tickets.news.money_on_its_way',
  by_hand: 'yiggle_hive.tickets.news.money_by_hand',
  failed: 'yiggle_hive.tickets.news.money_failed',
};

function ToDo({ one, money }) {
  const reasons = [one.told === 'no_address' && t('todo_no_address'), one.money === 'by_hand' && t('todo_by_hand', { amount: money(one.minor) }), one.money === 'failed' && t('todo_failed')];

  return h('li', { className: styles.person },
    h('span', { className: styles.what }, h('a', { href: one.path }, one.name), h('span', { className: styles.sub }, reasons.filter(Boolean).join(' · '))));
}

function One({ news, currency, onAgain }) {
  const money = (minor) => formatMoney(minor, currency, interfaceLocale());

  return h('li', { className: styles.record },
    h('div', null,
      h('strong', null, news.subject),
      h('p', { className: styles.sub }, [momentOfToday(news.writtenAt, interfaceLocale()), news.for ?? t('to_all')].join(' · ')),
      news.callsOff && h('span', { className: styles.badges }, h(Badge, { tone: 'danger' }, translate('yiggle_hive.tickets.called_off')))),
    h('p', { className: styles.text }, news.text),
    h('ul', { className: styles.outcomes }, outcomesOf(news).map(({ state, count, minor }) => h('li', { key: state }, translate(OUTCOMES[state], { count, amount: money(minor ?? 0) })))),
    news.toDo.length > 0 && h('details', { open: true },
      h('summary', { className: styles.summary }, t('todo')),
      h('ul', { className: styles.list }, news.toDo.map((one) => h(ToDo, { key: one.path, one, money })))),
    mayTryAgain(news) && h(Button, { small: true, icon: 'refresh', onClick: () => onAgain(news) }, t('again')));
}

/** What was told before, and what somebody still has to do about it. */
export default function NewsList({ all, currency, onAgain }) {
  return all.length > 0 && h(Card, { as: 'section' },
    h(SectionHeader, { title: t('before') }),
    h('ul', { className: styles.records }, all.map((news) => h(One, { key: news.id, news, currency, onAgain }))));
}
