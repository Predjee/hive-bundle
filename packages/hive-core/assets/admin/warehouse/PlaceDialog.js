import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import { Dialog, FieldLabel, Hint, SwitchRow, TextInput } from '../shared/ui';
import styles from './Warehouse.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.warehouse.${key}`, parameters);

const URL = '/admin/api/hive/warehouse/places';

/** New places, one or a whole row at once, or the name of the one that is given. */
export default function PlaceDialog({ place = null, onDone, onCancel }) {
  const [from, setFrom] = useState(place?.code ?? '');
  const [to, setTo] = useState('');
  const [reserve, setReserve] = useState(place?.reserve ?? false);
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);
  const isNew = place === null;

  const run = (request, told) => {
    setBusy(true);
    setError(null);
    request.then((answer) => onDone(told(answer)), (refused) => {
      setError(refused.message || translate('yiggle_hive.admin.request_failed'));
      setBusy(false);
    });
  };
  const save = () => (isNew
    ? run(sendForJson('POST', URL, { from, to, reserve }), ({ added }) => t('places.added', { count: added }))
    : run(sendForJson('PUT', `${URL}/${place.id}`, { code: from, reserve }), () => t('places.changed')));
  const isComplete = from.trim() !== '';

  const submit = (event) => {
    event.preventDefault();
    if (isComplete && !busy) {
      save();
    }
  };

  return h(Dialog, {
    open: true,
    title: isNew ? t('places.add_title') : t('places.change_title', { place: place.code }),
    cancelText: t('cancel'),
    confirmText: isNew ? t('places.add') : t('places.save'),
    confirmDisabled: !isComplete,
    confirmLoading: busy,
    describedByContent: false,
    onCancel,
    onConfirm: save,
  }, h('form', { className: styles.form, onSubmit: submit },
    h('div', null,
      h(FieldLabel, { htmlFor: 'hive-place-from' }, isNew ? t('places.from') : t('places.code')),
      h(TextInput, { id: 'hive-place-from', type: 'text', value: from, maxLength: 40, placeholder: 'A1-01', autoComplete: 'off', onChange: (event) => setFrom(event.target.value) })),
    isNew && h('div', null,
      h(FieldLabel, { htmlFor: 'hive-place-to' }, t('places.to')),
      h(TextInput, { id: 'hive-place-to', type: 'text', value: to, maxLength: 40, placeholder: 'A1-20', autoComplete: 'off', 'aria-describedby': 'hive-place-to-hint', onChange: (event) => setTo(event.target.value) }),
      h(Hint, { id: 'hive-place-to-hint' }, t('places.to_hint'))),
    h('div', null,
      h(SwitchRow, { id: 'hive-place-reserve', label: t('places.reserve'), describedBy: 'hive-place-reserve-hint', checked: reserve, onChange: setReserve }),
      h(Hint, { id: 'hive-place-reserve-hint' }, t('places.reserve_text'))),
    h('button', { type: 'submit', hidden: true }),
    error && h('p', { role: 'alert', className: styles.error }, error)));
}
