import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson, sendForJson } from '../../shared/request';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { FieldLabel, TextInput } from '../../shared/ui/Field';
import styles from './OrderDeliveryDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.address.${key}`, parameters);

const FIELDS = ['name', 'street', 'postalCode', 'city'];

/** A customer calls about a wrong house number: where the goods go changes, the invoice stays as it is. */
export default function OrderAddressDialog({ endpoint, onClose, onDone }) {
  const [address, setAddress] = useState(null);
  const [errorText, setErrorText] = useState(t('failed'));

  useEffect(() => {
    let current = true;
    getJson(endpoint).then((data) => current && setAddress(data), () => current && setAddress({}));

    return () => {
      current = false;
    };
  }, [endpoint]);

  const text = (field) => address?.[field] ?? '';
  const complete = FIELDS.every((field) => text(field).trim() !== '');
  const confirm = () => sendForJson('POST', endpoint, Object.fromEntries(FIELDS.map((field) => [field, text(field)]))).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('failed'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: [t('outcome'), address?.country ? t('country', { country: address.country }) : null].filter(Boolean),
    action: t('confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText,
    confirmDisabled: !complete,
    onConfirm: confirm,
    onCancel: onClose,
  }, h('div', { className: styles.fields }, FIELDS.map((field) => h('div', { key: field },
    h(FieldLabel, { htmlFor: `hive-order-address-${field}` }, t(`field.${field}`)),
    h(TextInput, { id: `hive-order-address-${field}`, value: text(field), disabled: address === null, onChange: (event) => setAddress({ ...address, [field]: event.target.value }) })))));
}
