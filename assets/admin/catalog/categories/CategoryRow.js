import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { WorkspaceRow } from '../../shared/workspace';

const h = React.createElement;

/** One category, indented under its parent; a search shows its whole path instead, as its parents may be filtered out. */
export default function CategoryRow({ row, searching, optionId, active, onSelect }) {
  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    depth: searching ? 0 : row.depth,
    title: searching ? row.path : row.name,
    sub: row.children > 0 ? translate('yiggle_hive.catalog.category.subcategory_count', { count: row.children }) : null,
  });
}
