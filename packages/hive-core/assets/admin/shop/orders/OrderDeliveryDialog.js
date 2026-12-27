import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson, sendForJson } from '../../shared/request';
import laterTab from '../../shared/laterTab';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { FieldLabel, TextInput } from '../../shared/ui/Field';
import SwitchRow from '../../shared/ui/SwitchRow';
import styles from './OrderDeliveryDialog.scss';
import { deliveryRequest, dialogKind, labelsUrl, parcelRequest, shipEndpoint } from './orderListState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.dialog.${key}`, parameters);

/** What goes in this parcel, a number per line. */
function ParcelGoods({ goods, chosen, onChoose }) {
  return h('fieldset', { className: styles.goods },
    h('legend', null, t('goods')),
    ...goods.map((line) => h('div', { key: line.id, className: styles.line },
      h(TextInput, { id: `hive-order-goods-${line.id}`, type: 'number', min: 0, max: line.units, className: styles.units, value: chosen[line.id] ?? line.units, onChange: (event) => onChoose({ ...chosen, [line.id]: event.target.value }) }),
      h('label', { htmlFor: `hive-order-goods-${line.id}` }, line.label, h('small', null, [t('of', { units: line.units }), line.number, line.text].filter(Boolean).join(' · '))))));
}

function TrackingLink({ link, onChange }) {
  return h('div', null,
    h(FieldLabel, { htmlFor: 'hive-order-link' }, t('link')),
    h(TextInput, { id: 'hive-order-link', type: 'url', value: link, placeholder: 'https://', onChange: (event) => onChange(event.target.value) }));
}

/** What is in the order, and who makes the label. */
function useGoods(endpoint, kind) {
  const [data, setData] = useState({ goods: [], service: null });
  useEffect(() => {
    if (kind === 'sent') {
      getJson(endpoint.replace(/\/sent$/, '/goods')).then((answer) => setData({ goods: answer.goods ?? [], service: answer.service ?? null }), () => {});
    }
  }, [endpoint, kind]);

  return data;
}

/** Sends it, and with a label opens that in a tab of its own. */
function send(endpoint, request, makesLabel) {
  const tab = makesLabel ? laterTab() : null;

  return sendForJson('POST', makesLabel ? shipEndpoint(endpoint) : endpoint, request).then((result) => {
    tab?.go(labelsUrl([endpoint]));

    return result;
  }, (error) => {
    tab?.close();
    throw error;
  });
}

/** Marks an order as sent or ready, with the mail to the customer on unless the editor turns it off. */
export default function OrderDeliveryDialog({ endpoint, onClose, onDone }) {
  const kind = dialogKind(endpoint);
  const [link, setLink] = useState('');
  const [tell, setTell] = useState(true);
  const [chosen, setChosen] = useState({});
  const [restFollows, setRestFollows] = useState(true);
  const { goods, service } = useGoods(endpoint, kind);
  const [withLabel, setWithLabel] = useState(true);
  const [errorText, setErrorText] = useState(t('failed'));
  const makesLabel = service !== null && withLabel;

  const parcel = parcelRequest(goods, chosen, restFollows);
  const confirm = () => send(endpoint, deliveryRequest(kind, { link: makesLabel ? '' : link, tell, parcel }), makesLabel).then(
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
    action: makesLabel ? t('confirm_label') : t(`confirm_${kind}`),
    cancelText: t('cancel'),
    errorText,
    onConfirm: confirm,
    onCancel: onClose,
  },
  kind === 'sent'
    ? h('div', { className: styles.fields },
      goods.reduce((sum, line) => sum + line.units, 0) > 1 ? h(ParcelGoods, { goods, chosen, onChoose: setChosen }) : null,
      parcel.units ? h(SwitchRow, { id: 'hive-order-rest', label: t('rest_follows'), checked: restFollows, onChange: setRestFollows }) : null,
      service ? h(SwitchRow, { id: 'hive-order-label', label: t('label', { service }), checked: withLabel, onChange: setWithLabel }) : null,
      makesLabel ? null : h(TrackingLink, { link, onChange: setLink }))
    : null,
  h(SwitchRow, { id: 'hive-order-tell', label: t('tell'), checked: tell, onChange: setTell }));
}
