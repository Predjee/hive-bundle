import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge } from '../../shared/ui';
import { WorkspaceRow } from '../../shared/workspace';

const h = React.createElement;

/** One form in the workspace's listbox: its title, its registrations and whether visitors can fill it in. */
export default function FormRow({ row, optionId, active, onSelect }) {
  const places = row.places === null || row.places === undefined || row.places === '' ? null : String(row.places);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    title: row.title || translate('yiggle_hive.form.no_title'),
    sub: places === null ? null : translate('yiggle_hive.form.row_places', { places }),
    badge: h(Badge, { tone: row.online ? 'success' : 'neutral' }, row.status),
  });
}
