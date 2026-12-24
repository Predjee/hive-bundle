import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { StatusBadge } from '../../shared/ui';
import { WorkspaceRow } from '../../shared/workspace';
import { rowSummary, standingOf, usesLine } from './discountListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.discount_codes.${key}`, parameters);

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
    detail: usesLine(row, t),
    badge: standing ? h(StatusBadge, { kind: 'discount', status: standing }) : null,
  });
}
