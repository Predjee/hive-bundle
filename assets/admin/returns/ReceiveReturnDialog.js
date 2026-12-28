import React, { useState } from 'react';
import SwitchRow from '../shared/ui/SwitchRow';
import ReturnDialog, { words } from './ReturnDialog';
import ReturnedGoods from './ReturnedGoods';
import { receiveRequest } from './returnRequests';
import useAnswer from './useAnswer';

const h = React.createElement;
const t = words('receive');

/** What came out of the parcel, and what of it goes back on the shelf. */
export default function ReceiveReturnDialog({ endpoint, onClose, onDone }) {
  const { answer } = useAnswer(endpoint, { goods: [] });
  const [arrived, setArrived] = useState({});
  const [sellable, setSellable] = useState({});
  const [tell, setTell] = useState(true);
  const request = () => receiveRequest(answer.goods, arrived, sellable, tell, answer.isBroken === true);
  const shown = request();

  return h(ReturnDialog, { title: t('title'), outcome: t('outcome'), action: t('confirm'), endpoint, request, onClose, onDone },
    h(ReturnedGoods, {
      goods: answer.goods,
      of: (line) => t('of', { units: line.units }),
      columns: [
        { key: 'arrived', label: t('arrived'), most: (line) => line.units, value: (line) => arrived[line.id] ?? shown.received[line.id], onChange: (line, value) => setArrived({ ...arrived, [line.id]: value }) },
        { key: 'sellable', label: t('sellable'), most: (line) => shown.received[line.id], value: (line) => sellable[line.id] ?? shown.sellable[line.id], onChange: (line, value) => setSellable({ ...sellable, [line.id]: value }) },
      ],
    }),
    h(SwitchRow, { id: 'hive-return-tell', label: t('tell'), checked: tell, onChange: setTell }));
}
