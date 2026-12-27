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
  const [errorText, setErrorText] = useState(t('failed'));
  const confirm = () => onConfirm({ link: link.trim(), tell }).catch((error) => {
    setErrorText(error.message || t('failed'));
    throw error;
  });

  return h(ConsequenceDialog, {
    open: true,
    title: order.pickedUp ? t('title_ready', { order: order.reference }) : t('title_send', { order: order.reference }),
    consequences: [order.complete ? t('outcome') : t('outcome_part')],
    action: order.pickedUp ? t('confirm_ready') : t('confirm_send'),
    cancelText: t('cancel'),
    errorText,
    onConfirm: confirm,
    onCancel,
  }, h('div', { className: styles.stack },
    !order.pickedUp && h('div', null,
      h(FieldLabel, { htmlFor: 'hive-pack-link' }, t('link')),
      h(TextInput, { id: 'hive-pack-link', type: 'url', value: link, placeholder: 'https://', onChange: (event) => setLink(event.target.value) })),
    h(SwitchRow, { id: 'hive-pack-tell', label: t('tell'), checked: tell, onChange: setTell })));
}
