import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../../shared/ui';
import { RecordSummary } from '../../shared/workspace';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.category.${key}`, parameters);

/** The chosen category with where it sits, and what can be done with it, each only where the editor may. */
export default function CategoryDetail({ row, actions }) {
  const button = (key, label, icon, onClick, variant = 'secondary') => (onClick
    ? h(Button, { key, variant, small: true, icon, onClick }, label)
    : null);

  return h(RecordSummary, {
    title: row?.name ?? '',
    actions: [
      button('edit', translate('yiggle_hive.catalog.product.edit'), 'pen', actions.edit, 'primary'),
      button('add', t('add_below'), 'plus', actions.addBelow),
      button('move', t('move'), 'chevronRight', actions.move),
      button('delete', translate('sulu_admin.delete'), 'trash', actions.remove, 'ghost'),
    ],
    facts: row ? [
      [t('path'), row.path],
      [t('subcategories'), String(row.children)],
    ] : [],
  });
}
