import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../../shared/ui';
import ProductBadges from './ProductBadges';
import ProductPicture from './ProductPicture';
import styles from './Products.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.product.${key}`, parameters);

function factsOf(row) {
  return [
    [row.variants > 0 ? 'model_number' : 'sku', row.sku],
    ['product_type', row.productType],
    ['variants', row.variants > 0 ? String(row.variants) : null],
    ['completeness', Number.isInteger(row.required) && row.required > 0 ? t('score', { filled: row.filled, required: row.required }) : null],
    ['incomplete_in', row.incompleteIn || null],
  ].filter(([, value]) => typeof value === 'string' && value !== '');
}

/** The chosen product at a glance, with *Edit* to its form and *Delete*. A product not loaded in the list shows only the actions. */
export default function ProductDetail({ row, deletable, onEdit, onDelete }) {
  return h('div', { className: styles.detail },
    h('header', { className: styles.head },
      h(ProductPicture, { src: row?.image, large: true }),
      h('div', { className: styles.name },
        h('h2', { className: styles.title }, row?.name || t('no_name')),
        row ? h(ProductBadges, { row }) : null),
      h('div', { className: styles.actions },
        h(Button, { variant: 'primary', small: true, icon: 'pen', onClick: onEdit }, t('edit')),
        deletable ? h(Button, { variant: 'ghost', small: true, icon: 'trash', onClick: onDelete }, translate('sulu_admin.delete')) : null)),
    row ? h('dl', { className: styles.facts }, factsOf(row).map(([key, value]) => h('div', { key, className: styles.fact },
      h('dt', null, t(key)),
      h('dd', null, value)))) : null);
}
