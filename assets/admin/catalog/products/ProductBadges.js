import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, classNames } from '../../shared/ui';
import { rowBadges } from './productListState';
import styles from './Products.scss';

const h = React.createElement;

/** *Switched off* and *Incomplete: 8 of 10*, the flags a product carries; nothing for one that is fine. */
export default function ProductBadges({ row, start = false }) {
  const badges = rowBadges(row);
  if (badges.length === 0) {
    return null;
  }

  return h('span', { className: classNames(styles.badges, start && styles.start) }, badges.map((badge) => (badge.kind === 'disabled'
    ? h(Badge, { key: badge.kind }, translate('yiggle_hive.catalog.product.badge_disabled'))
    : h(Badge, { key: badge.kind, tone: 'warning' }, translate('yiggle_hive.catalog.product.badge_incomplete', { filled: badge.filled, required: badge.required })))));
}
