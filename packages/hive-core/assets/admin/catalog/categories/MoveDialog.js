import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog, FieldLabel, Note, Select } from '../../shared/ui';
import { destinationsOf } from './categoryOutline';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.category.${key}`, parameters);

/** Choose where the category goes: the top or another category outside its own branch. */
export default function MoveDialog({ open, rows, row, onCancel, onMove }) {
  const [destination, setDestination] = useState(null);
  const [state, setState] = useState('idle');
  useEffect(() => {
    setDestination(null);
    setState('idle');
  }, [open, row?.id]);
  if (!row) {
    return null;
  }
  const move = () => {
    setState('moving');
    onMove(destination).catch(() => setState('failed'));
  };

  return h(Dialog, {
    open,
    title: t('move_title', { name: row.name }),
    cancelText: translate('sulu_admin.cancel'),
    confirmText: t('move'),
    confirmDisabled: destination === null || state === 'moving',
    confirmLoading: state === 'moving',
    describedByContent: false,
    onCancel,
    onConfirm: move,
  },
  h(FieldLabel, { htmlFor: 'hive-category-destination' }, t('move_to')),
  h(Select, {
    id: 'hive-category-destination',
    value: destination,
    items: destinationsOf(rows, row.id, t('top_level')),
    placeholder: t('move_choose'),
    onChange: setDestination,
  }),
  state === 'failed' ? h(Note, { tone: 'attention' }, t('move_failed')) : null);
}
