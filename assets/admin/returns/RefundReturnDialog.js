import React, { useState } from 'react';
import SwitchRow from '../shared/ui/SwitchRow';
import ReturnDialog, { words } from './ReturnDialog';
import styles from './ReturnedGoods.scss';
import { planUrl, toggled } from './returnRequests';
import useAnswer from './useAnswer';

const h = React.createElement;
const t = words('refund');

/** The money of what came back; the server counts it, with the delivery when nothing stays with the customer. */
export default function RefundReturnDialog({ endpoint, onClose, onDone }) {
  const [chosen, setChosen] = useState(null);
  const { answer, failed } = useAnswer(planUrl(endpoint, chosen), { goods: [], beside: [], amount: null });
  const positions = chosen ?? answer.beside.filter((row) => row.chosen).map((row) => row.position);
  const amount = answer.amount ?? '…';
  const outcome = typeof failed === 'string' ? failed : answer.amount === null ? t('loading') : t('outcome', { amount });

  return h(ReturnDialog, { title: t('title'), outcome, action: t('confirm', { amount }), endpoint, request: () => ({ with: positions }), onClose, onDone },
    h('p', null, answer.goods.join(', ')),
    answer.beside.length > 0
      ? h('fieldset', { className: styles.beside }, h('legend', null, t('beside')), ...answer.beside.map((row) => h(SwitchRow, {
        key: row.position,
        id: `hive-return-beside-${row.position}`,
        label: `${row.label} · ${row.amount}`,
        checked: positions.includes(row.position),
        onChange: () => setChosen(toggled(positions, row.position)),
      })))
      : null);
}
