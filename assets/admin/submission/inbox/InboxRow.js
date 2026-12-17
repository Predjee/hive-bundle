import React from 'react';
import { Avatar, MoneyText } from '../../shared/ui';
import RowBadge from './RowBadge';
import { relativeTime, rowSummary, rowTitle } from './inboxState';
import styles from './InboxView.scss';

const h = React.createElement;

/** One submission in the inbox's listbox. */
export default function InboxRow({ row, optionId, active, followUp, now, locale, onSelect }) {
  const name = rowTitle(row);
  const summary = rowSummary(row);

  return h('li', {
    id: optionId,
    role: 'option',
    'aria-selected': active ? 'true' : 'false',
    className: styles.row,
    onClick: () => onSelect(row.id),
  },
  h(Avatar, { name, colorKey: row.id }),
  h('span', { className: styles.main },
    h('span', { className: styles.title }, name),
    summary ? h('span', { className: styles.sub }, summary) : null,
    h('time', { dateTime: row.createdAt, className: styles.time }, relativeTime(row.createdAt, now, locale))),
  h('span', { className: styles.meta },
    Number.isSafeInteger(row.amount) && row.amount > 0
      ? h('span', { className: styles.amount }, h(MoneyText, { amount: row.amount, currency: row.currency, locale }))
      : null,
    h(RowBadge, { row, followUp })));
}
