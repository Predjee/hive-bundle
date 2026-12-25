import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../../shared/request';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { FieldLabel, TextInput } from '../../shared/ui/Field';
import SwitchRow from '../../shared/ui/SwitchRow';
import { deliveryRequest, dialogKind } from './orderListState';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.shop.orders.dialog.${key}`);

/** Marks an order as sent or ready, with the mail to the customer on unless the editor turns it off. */
export default function OrderDeliveryDialog({ endpoint, onClose, onDone }) {
  const kind = dialogKind(endpoint);
  const [link, setLink] = useState('');
  const [tell, setTell] = useState(true);
  const [errorText, setErrorText] = useState(t('failed'));

  const confirm = () => sendForJson('POST', endpoint, deliveryRequest(kind, { link, tell })).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('failed'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t(`title_${kind}`),
    consequences: [t(`outcome_${kind}`)],
    action: t(`confirm_${kind}`),
    cancelText: t('cancel'),
    errorText,
    onConfirm: confirm,
    onCancel: onClose,
  },
  kind === 'sent'
    ? h('div', null,
      h(FieldLabel, { htmlFor: 'hive-order-link' }, t('link')),
      h(TextInput, { id: 'hive-order-link', type: 'url', value: link, placeholder: 'https://', onChange: (event) => setLink(event.target.value) }))
    : null,
  h(SwitchRow, { id: 'hive-order-tell', label: t('tell'), checked: tell, onChange: setTell }));
}
