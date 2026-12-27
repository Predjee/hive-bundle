import React from 'react';
import { Avatar, MoneyText } from '../../shared/ui';
import { WorkspaceRow } from '../../shared/workspace';
import RowBadge from './RowBadge';
import { relativeTime, rowSummary, rowTitle } from './inboxState';

const h = React.createElement;

/** One submission in the inbox's listbox. */
export default function InboxRow({ row, optionId, active, check, followUp, now, locale, onSelect }) {
  const name = rowTitle(row);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    check,
    onSelect,
    leading: h(Avatar, { name, colorKey: row.id }),
    title: name,
    sub: rowSummary(row),
    detail: h('time', { dateTime: row.createdAt }, relativeTime(row.createdAt, now, locale)),
    amount: Number.isSafeInteger(row.amount) && row.amount > 0 ? h(MoneyText, { amount: row.amount, currency: row.currency, locale }) : null,
    badge: h(RowBadge, { row, followUp }),
  });
}
