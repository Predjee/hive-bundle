import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../../shared/ui';
import ProductBadges from './ProductBadges';
import ProductPicture from './ProductPicture';
import { RecordSummary } from '../../shared/workspace';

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

/** The chosen product at a glance, with *Edit* to its form and *Delete*. */
export default function ProductDetail({ row, deletable, onEdit, onDelete }) {
  return h(RecordSummary, {
    leading: h(ProductPicture, { src: row?.image, large: true }),
    title: row?.name || t('no_name'),
    badges: row ? h(ProductBadges, { row }) : null,
    actions: [
      h(Button, { key: 'edit', variant: 'primary', small: true, icon: 'pen', onClick: onEdit }, t('edit')),
      deletable ? h(Button, { key: 'delete', variant: 'ghost', small: true, icon: 'trash', onClick: onDelete }, translate('sulu_admin.delete')) : null,
    ],
    facts: row ? factsOf(row).map(([key, value]) => [t(key), value]) : [],
  });
}
