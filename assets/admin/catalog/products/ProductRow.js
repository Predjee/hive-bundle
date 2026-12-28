import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { WorkspaceRow } from '../../shared/workspace';
import ProductBadges from './ProductBadges';
import ProductPicture from './ProductPicture';
import { rowSummary, stockText } from './productListState';

const h = React.createElement;
const variantsText = (count) => translate('yiggle_hive.catalog.product.variant_count', { count });
const inStockText = (count) => translate('yiggle_hive.catalog.product.in_stock', { count });

/** One product in the workspace's listbox: its picture, name, article number, type and variants, its flags, and what it costs and how many are left. */
export default function ProductRow({ row, optionId, active, onSelect }) {
  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    leading: h(ProductPicture, { src: row.image }),
    title: row.name || translate('yiggle_hive.catalog.product.no_name'),
    sub: rowSummary(row, variantsText),
    // On a line of their own, so a long name is not cut for them.
    detail: h(ProductBadges, { row }),
    amount: row.price ?? null,
    badge: h('small', null, stockText(row, inStockText)),
  });
}

