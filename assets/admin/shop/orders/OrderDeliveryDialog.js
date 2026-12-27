import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson, sendForJson } from '../../shared/request';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { FieldLabel, TextInput } from '../../shared/ui/Field';
import SwitchRow from '../../shared/ui/SwitchRow';
import styles from './OrderDeliveryDialog.scss';
import { deliveryRequest, dialogKind, parcelRequest } from './orderListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.dialog.${key}`, parameters);

/** Marks an order as sent or ready, with the mail to the customer on unless the editor turns it off. */
export default function OrderDeliveryDialog({ endpoint, onClose, onDone }) {
  const kind = dialogKind(endpoint);
  const [link, setLink] = useState('');
  const [tell, setTell] = useState(true);
  const [goods, setGoods] = useState([]);
  const [chosen, setChosen] = useState({});
  const [restFollows, setRestFollows] = useState(true);
  const [errorText, setErrorText] = useState(t('failed'));

  const parcel = parcelRequest(goods, chosen, restFollows);
  useEffect(() => {
    if (kind === 'sent') {
      getJson(endpoint.replace(/\/sent$/, '/goods')).then((data) => setGoods(data.goods ?? []), () => {});
    }
  }, [endpoint, kind]);

  const confirm = () => sendForJson('POST', endpoint, deliveryRequest(kind, { link, tell, parcel })).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('failed'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t(`title_${kind}`),
    consequences: [parcel.units && restFollows ? t('outcome_part') : t(`outcome_${kind}`)],
    action: t(`confirm_${kind}`),
    cancelText: t('cancel'),
    errorText,
    onConfirm: confirm,
    onCancel: onClose,
  },
  kind === 'sent'
    ? h('div', { className: styles.fields },
      goods.reduce((sum, line) => sum + line.units, 0) > 1 ? h('fieldset', { className: styles.goods },
        h('legend', null, t('goods')),
        ...goods.map((line) => h('div', { key: line.id, className: styles.line },
          h(TextInput, { id: `hive-order-goods-${line.id}`, type: 'number', min: 0, max: line.units, className: styles.units, value: chosen[line.id] ?? line.units, onChange: (event) => setChosen({ ...chosen, [line.id]: event.target.value }) }),
          h('label', { htmlFor: `hive-order-goods-${line.id}` }, line.label, h('small', null, [t('of', { units: line.units }), line.number, line.text].filter(Boolean).join(' · ')))))) : null,
      parcel.units ? h(SwitchRow, { id: 'hive-order-rest', label: t('rest_follows'), checked: restFollows, onChange: setRestFollows }) : null,
      h(FieldLabel, { htmlFor: 'hive-order-link' }, t('link')),
      h(TextInput, { id: 'hive-order-link', type: 'url', value: link, placeholder: 'https://', onChange: (event) => setLink(event.target.value) }))
    : null,
  h(SwitchRow, { id: 'hive-order-tell', label: t('tell'), checked: tell, onChange: setTell }));
}
