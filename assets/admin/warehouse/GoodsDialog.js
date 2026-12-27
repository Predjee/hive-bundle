import React, { useEffect, useRef, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import { ChoiceCards, Dialog, FieldLabel, TextInput } from '../shared/ui';
import { bodyOf, startOf } from './warehouseModel';
import styles from './Warehouse.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.warehouse.${key}`, parameters);

const FIELDS = { 'put-in': ['place', 'units'], move: ['to', 'units'], count: ['units'] };

/** False on the last field. */
function toNextField(form) {
  const inputs = [...form.querySelectorAll('input[type=text], input[type=number]')];
  const following = inputs[inputs.indexOf(document.activeElement) + 1];
  following?.focus();
  following?.select();

  return following !== undefined;
}

/** Put goods on a place, move them or write down how many there are. A scanner ends with Enter, which goes on to the next field. */
export default function GoodsDialog({ action, product, place = null, onDone, onCancel }) {
  const [values, setValues] = useState(() => startOf(action, product, place));
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);
  const form = useRef(null);
  useEffect(() => {
    // Back to what was refused, so the next scan replaces it.
    const input = error === null ? null : form.current?.querySelector(`#hive-warehouse-${error.field}`);
    input?.focus();
    input?.select();
  }, [error]);
  const change = (name, value) => setValues((before) => ({ ...before, [name]: value }));
  const body = bodyOf(action, product.item, values);
  const name = action.replace('-', '_');

  const save = () => {
    setBusy(true);
    setError(null);
    sendForJson('POST', `/admin/api/hive/warehouse/goods/${action}`, body).then(() => onDone(t(`${name}.done`, { product: product.label, count: body.units, place: String(body.to ?? body.place).toUpperCase() })), (refused) => {
      setError({ text: refused.message || translate('yiggle_hive.admin.request_failed'), field: refused.data?.property || 'units' });
      setBusy(false);
    });
  };

  const next = (event) => {
    event.preventDefault();
    if (!toNextField(event.currentTarget) && body !== null && !busy) {
      save();
    }
  };

  return h(Dialog, {
    open: true,
    title: t(`${name}.title`, { product: product.label, place: place?.code ?? '' }),
    cancelText: t('cancel'),
    confirmText: t(`${name}.confirm`),
    confirmDisabled: body === null,
    confirmLoading: busy,
    describedByContent: false,
    onCancel,
    onConfirm: save,
  }, h('form', { ref: form, className: styles.form, onSubmit: next },
    FIELDS[action].map((field) => h('div', { key: field },
      h(FieldLabel, { htmlFor: `hive-warehouse-${field}` }, t(`${name}.${field}`)),
      h(TextInput, { id: `hive-warehouse-${field}`, type: field === 'units' ? 'number' : 'text', min: action === 'count' ? 0 : 1, value: values[field], autoComplete: 'off', onChange: (event) => change(field, event.target.value) }))),
    action === 'put-in' && product.forSale !== null && h(ChoiceCards, {
      name: 'hive-warehouse-new',
      legend: t('put_in.new_question'),
      value: values.isNew ? 'new' : 'known',
      choices: ['new', 'known'].map((value) => ({ value, label: t(`put_in.choice.${value}`), help: t(`put_in.choice_help.${value}`) })),
      onChange: (value) => change('isNew', value === 'new'),
    }),
    // The button of the dialog stands outside the form; Enter needs one inside it.
    h('button', { type: 'submit', hidden: true }),
    error && h('p', { role: 'alert', className: styles.error }, error.text)));
}
