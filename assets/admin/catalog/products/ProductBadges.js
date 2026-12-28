import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge } from '../../shared/ui';
import { rowBadges } from './productListState';
import styles from './Products.scss';

const h = React.createElement;

const LOOKS = {
  disabled: () => ({ label: translate('yiggle_hive.catalog.product.badge_disabled') }),
  draft: () => ({ tone: 'info', label: translate('yiggle_hive.catalog.product.badge_draft') }),
  incomplete: ({ filled, required }) => ({ tone: 'warning', label: translate('yiggle_hive.catalog.product.badge_incomplete', { filled, required }) }),
  missing: ({ names, more }) => ({ tone: 'warning', label: translate('yiggle_hive.catalog.product.badge_missing', { names, more }) }),
  no_variant: () => ({ tone: 'warning', label: translate('yiggle_hive.catalog.product.badge_no_variant') }),
  sold_out: () => ({ tone: 'danger', label: translate('yiggle_hive.catalog.product.badge_sold_out') }),
  later: () => ({ label: translate('yiggle_hive.catalog.product.badge_later') }),
  low: ({ left }) => ({ tone: 'warning', label: translate('yiggle_hive.catalog.product.badge_low', { left }) }),
};

/** *Switched off*, *Missing: Description*, *Sold out* or *Low: 2 left*, the flags a product carries. */
export default function ProductBadges({ row }) {
  const badges = rowBadges(row);
  if (badges.length === 0) {
    return null;
  }

  return h('span', { className: styles.badges }, badges.map((badge) => {
    const { tone, label } = LOOKS[badge.kind](badge);

    return h(Badge, { key: badge.kind, tone }, label);
  }));
}
