import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog, FieldLabel, SwitchRow, TextInput } from '../shared/ui';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.pack.${key}`, parameters);

/** The box goes out, or stands ready for the customer. */
export default function PackDialog({ order, onConfirm, onCancel }) {
  const [link, setLink] = useState('');
  const [tell, setTell] = useState(true);
  const [withLabel, setWithLabel] = useState(true);
  const [errorText, setErrorText] = useState(t('failed'));
  const service = order.pickedUp ? null : order.service;
  const makesLabel = service !== null && withLabel;
  const confirm = () => onConfirm({ link: makesLabel ? '' : link.trim(), tell, label: makesLabel }).catch((error) => {
    setErrorText(error.message || t('failed'));
    throw error;
  });

  const send = makesLabel ? t('confirm_label') : t('confirm_send');
  const action = order.pickedUp ? t('confirm_ready') : send;

  return h(ConsequenceDialog, {
    open: true,
    title: order.pickedUp ? t('title_ready', { order: order.reference }) : t('title_send', { order: order.reference }),
    consequences: [order.complete ? t('outcome') : t('outcome_part')],
    action,
    cancelText: t('cancel'),
    errorText,
    onConfirm: confirm,
    onCancel,
  }, h('div', { className: styles.stack },
    service && h(SwitchRow, { id: 'hive-pack-label', label: t('label', { service }), checked: withLabel, onChange: setWithLabel }),
    !order.pickedUp && !makesLabel && h('div', null,
      h(FieldLabel, { htmlFor: 'hive-pack-link' }, t('link')),
      h(TextInput, { id: 'hive-pack-link', type: 'url', value: link, placeholder: 'https://', onChange: (event) => setLink(event.target.value) })),
    h(SwitchRow, { id: 'hive-pack-tell', label: t('tell'), checked: tell, onChange: setTell })));
}
