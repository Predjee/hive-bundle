import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, StatusBadge } from '../../shared/ui';
import { factsOf, standingOf } from './discountListState';
import styles from './DiscountDetail.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.commerce.discount_codes.${key}`);

function day(iso) {
  return new Intl.DateTimeFormat(document.documentElement.lang || undefined, { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(iso));
}

/**
 * The chosen code or series at a glance, with *Edit* to its details and *Delete*. A row not loaded in the list (a
 * shared link) shows only the actions.
 */
export default function DiscountDetail({ row, editable, onEdit, onDelete }) {
  const standing = standingOf(row);

  return h('div', { className: styles.detail },
    h('header', { className: styles.head },
      h('div', { className: styles.name },
        h('h2', { className: styles.title }, row?.name ?? t('pane')),
        standing ? h(StatusBadge, { kind: 'discount', status: standing }) : null),
      h('div', { className: styles.actions },
        h(Button, { variant: 'primary', small: true, icon: 'pen', onClick: onEdit }, editable ? t('edit') : t('open')),
        editable ? h(Button, { variant: 'ghost', small: true, icon: 'trash', onClick: onDelete }, translate('sulu_admin.delete')) : null)),
    h('dl', { className: styles.facts },
      factsOf(row, day).map(([key, value]) => h('div', { key, className: styles.fact },
        h('dt', null, t(key)),
        h('dd', null, value)))));
}
