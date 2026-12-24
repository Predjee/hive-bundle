import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { WorkspaceRow } from '../../shared/workspace';
import ProductBadges from './ProductBadges';
import ProductPicture from './ProductPicture';
import { rowSummary } from './productListState';

const h = React.createElement;
const variantsText = (count) => translate('yiggle_hive.catalog.product.variant_count', { count });

/** One product in the workspace's listbox: its picture, name, article number, type and variants, and its flags. */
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
    detail: h(ProductBadges, { row, start: true }),
  });
}

