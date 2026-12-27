import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog } from '../../shared/ui';
import SwitchRow from '../../shared/ui/SwitchRow';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.shop.orders.batch.${key}`, parameters);

/** The parcels of today in one go, with the mail to each customer on unless the editor turns it off. */
export default function OrderBatchDialog({ open, count, makesLabels, onConfirm, onCancel }) {
  const [tell, setTell] = useState(true);
  const [labels, setLabels] = useState(true);

  return h(ConsequenceDialog, {
    open,
    title: t('title', { count }),
    consequences: [t('outcome'), t('outcome_other')],
    action: t('confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText: translate('yiggle_hive.admin.request_failed'),
    onConfirm: () => onConfirm(tell, makesLabels && labels),
    onCancel,
  }, h(React.Fragment, null,
    makesLabels ? h(SwitchRow, { id: 'hive-orders-labels', label: t('labels'), checked: labels, onChange: setLabels }) : null,
    h(SwitchRow, { id: 'hive-orders-tell', label: t('tell'), checked: tell, onChange: setTell })));
}
