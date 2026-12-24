import React from 'react';
import { StatusBadge } from '../../shared/ui';
import { WorkspaceRow } from '../../shared/workspace';
import { rowSummary, standingOf } from './discountListState';

const h = React.createElement;

/** One code or series in the workspace's listbox: its code or name, what kind and how much, how often used, where it stands. */
export default function DiscountRow({ row, optionId, active, onSelect }) {
  const standing = standingOf(row);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    title: row.name,
    sub: rowSummary(row),
    detail: row.uses || null,
    badge: standing ? h(StatusBadge, { kind: 'discount', status: standing }) : null,
  });
}
