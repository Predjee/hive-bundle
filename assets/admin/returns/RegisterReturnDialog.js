import React, { useState } from 'react';
import PillChoices from '../shared/ui/PillChoices';
import SwitchRow from '../shared/ui/SwitchRow';
import ReturnDialog, { words } from './ReturnDialog';
import ReturnedGoods from './ReturnedGoods';
import styles from './ReturnedGoods.scss';
import { registerRequest } from './returnRequests';
import useAnswer from './useAnswer';

const h = React.createElement;
const t = words('register');

/** For a customer who called, or stands at the counter. */
export default function RegisterReturnDialog({ endpoint, onClose, onDone }) {
  const { answer } = useAnswer(endpoint, { goods: [], reasons: [] });
  const [chosen, setChosen] = useState({});
  const [reason, setReason] = useState('');
  const [tell, setTell] = useState(true);
  const request = () => registerRequest(answer.goods, chosen, { reason, tell });
  const shown = request().units;

  return h(ReturnDialog, { title: t('title'), outcome: t('outcome'), action: t('confirm'), endpoint, request, onClose, onDone },
    h(ReturnedGoods, {
      goods: answer.goods,
      of: (line) => t('of', { units: line.units }),
      columns: [{ key: 'units', label: t('units'), most: (line) => line.units, value: (line) => chosen[line.id] ?? shown[line.id], onChange: (line, value) => setChosen({ ...chosen, [line.id]: value }) }],
    }),
    h(PillChoices, { name: 'hive-return-reason', legend: t('reason'), value: reason, choices: [{ value: '', label: t('no_reason') }, ...answer.reasons], onChange: setReason }),
    h('div', { className: styles.more }, h(SwitchRow, { id: 'hive-return-tell', label: t('tell'), checked: tell, onChange: setTell })));
}
