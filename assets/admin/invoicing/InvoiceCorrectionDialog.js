import React, { useEffect, useState } from 'react';
import { Checkbox } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson, sendForJson } from '../shared/request';
import ConsequenceDialog from '../shared/ui/ConsequenceDialog';
import { FieldLabel, TextInput } from '../shared/ui/Field';
import styles from './InvoiceCorrectionDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoice_correction.${key}`, parameters);

const FIELDS = ['companyName', 'name', 'street', 'postalCode', 'city', 'taxId', 'reference'];

/** "Can our company name be on it?" The old invoice is credited and the customer gets a new one; no money moves. */
export default function InvoiceCorrectionDialog({ endpoint, onClose, onDone }) {
  const [number, setNumber] = useState(null);
  const [fields, setFields] = useState({});
  const [tell, setTell] = useState(true);
  const [errorText, setErrorText] = useState(t('failed'));

  useEffect(() => {
    let current = true;
    getJson(endpoint).then((data) => {
      if (current) {
        setNumber(data.number);
        setFields(data.fields);
      }
    }, () => {});

    return () => {
      current = false;
    };
  }, [endpoint]);

  const text = (field) => fields[field] ?? '';
  const confirm = () => sendForJson('POST', endpoint, { ...Object.fromEntries(FIELDS.map((field) => [field, text(field)])), tell }).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('failed'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: number === null ? [] : [t('outcome', { number }), t('tax_stays')],
    action: t('confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText,
    confirmDisabled: number === null || (text('companyName').trim() === '' && text('name').trim() === ''),
    onConfirm: confirm,
    onCancel: onClose,
  }, h('div', { className: styles.fields },
    FIELDS.map((field) => h('div', { key: field },
      h(FieldLabel, { htmlFor: `hive-invoice-${field}` }, t(`field.${field}`)),
      h(TextInput, { id: `hive-invoice-${field}`, value: text(field), disabled: number === null, onChange: (event) => setFields({ ...fields, [field]: event.target.value }) }))),
    h(Checkbox, { checked: tell, onChange: setTell }, t('tell'))));
}
