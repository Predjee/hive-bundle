import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button } from '../../shared/ui';
import { RecordSummary } from '../../shared/workspace';
import { factsOf, flagsOf } from './setupKinds';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.setup.${key}`, parameters);
const yesNo = (value) => (value === true ? translate('yiggle_hive.catalog.product.filter_yes') : value === false ? translate('yiggle_hive.catalog.product.filter_no') : null);

/** The chosen product type, property or tab at a glance, with *Edit* to its document and *Delete*. */
export default function SetupDetail({ kind, row, deletable, onEdit, onDelete }) {
  const flags = flagsOf(kind, row);

  return h(RecordSummary, {
    title: row?.label ?? '',
    badges: flags.length > 0 ? flags.map((flag) => h(Badge, { key: flag }, t(`column.${flag}`))) : null,
    actions: [
      h(Button, { key: 'edit', variant: 'primary', small: true, icon: 'pen', onClick: onEdit }, translate('yiggle_hive.catalog.product.edit')),
      deletable ? h(Button, { key: 'delete', variant: 'ghost', small: true, icon: 'trash', onClick: onDelete }, translate('sulu_admin.delete')) : null,
    ],
    facts: factsOf(kind, row, yesNo).map(([key, value]) => [t(`column.${key}`), value]),
  });
}
