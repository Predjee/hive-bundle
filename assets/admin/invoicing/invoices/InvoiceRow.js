import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, StatusBadge } from '../../shared/ui';
import { WorkspaceRow } from '../../shared/workspace';
import { dateText } from '../../shared/moments.js';
import { rowBadge, rowSummary } from './invoiceListState';

const h = React.createElement;

function RowBadge({ row }) {
  const badge = rowBadge(row);
  if (badge === null) {
    return null;
  }

  return badge.kind === 'credit_note'
    ? h(Badge, null, translate('yiggle_hive.commerce.invoices.kind.credit_note'))
    : h(StatusBadge, { kind: 'invoice', status: badge.status });
}

/** One invoice or credit note in the workspace's listbox: its number, who and what for, when, how much, where it stands. */
export default function InvoiceRow({ row, optionId, active, locale, onSelect }) {
  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    title: row.number,
    sub: rowSummary(row),
    detail: row.issuedAt ? h('time', { dateTime: row.issuedAt }, dateText(row.issuedAt, locale)) : null,
    amount: row.amount,
    badge: h(RowBadge, { row }),
  });
}
