import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, StatusBadge } from '../../shared/ui';
import { RecordSummary } from '../../shared/workspace';
import { factsOf, standingOf } from './discountListState';
import { interfaceLocale } from '../../shared/interfaceLocale';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.commerce.discount_codes.${key}`);

function day(iso) {
  return new Intl.DateTimeFormat(interfaceLocale(), { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(iso));
}

/** The chosen code or series at a glance, with *Edit* to its details and *Delete*. */
export default function DiscountDetail({ row, editable, onEdit, onDelete }) {
  const standing = standingOf(row);

  return h(RecordSummary, {
    title: row?.name ?? t('pane'),
    badges: standing ? h(StatusBadge, { kind: 'discount', status: standing }) : null,
    actions: [
      h(Button, { key: 'edit', variant: 'primary', small: true, icon: 'pen', onClick: onEdit }, editable ? t('edit') : t('open')),
      editable ? h(Button, { key: 'delete', variant: 'ghost', small: true, icon: 'trash', onClick: onDelete }, translate('sulu_admin.delete')) : null,
    ],
    facts: factsOf(row, day).map(([key, value]) => [t(key), value]),
  });
}
