import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { getJson, sendForJson } from '../shared/request';
import { Dialog, FieldLabel, Hint, Note, Select, SwitchRow, TextInput } from '../shared/ui';
import { dayOf, hoursText } from './event/timesModel';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.time.${key}`, parameters);

const failed = (error) => error.message || translate('yiggle_hive.tickets.door.needs_connection');

/** Somebody comes at another time, alone or with everybody they came with. */
export default function DoorTime({ url, ticket, onMoved, onClose }) {
  const [day, setDay] = useState(dayOf(new Date(ticket.slot.from)));
  const [offer, setOffer] = useState(null);
  const [time, setTime] = useState(null);
  const [together, setTogether] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const address = `${url}/${ticket.id}/time`;

  useEffect(() => {
    let isOld = false;
    setOffer(null);
    setTime(null);
    if (day !== '') {
      getJson(`${address}?day=${day}`).then((found) => !isOld && setOffer(found), (reason) => !isOld && setError(failed(reason)));
    }

    return () => {
      isOld = true;
    };
  }, [address, day]);

  const move = () => {
    setBusy(true);
    setError(null);
    sendForJson('PUT', address, { time, together }).then(({ tickets }) => {
      onMoved(tickets);
      onClose();
    }, (reason) => {
      setBusy(false);
      setError(failed(reason));
    });
  };
  const chosen = offer?.times.find((one) => one.id === time);

  return h(Dialog, { open: true, title: t('title', { name: ticket.name ?? ticket.reference ?? ticket.label ?? '' }), cancelText: translate('yiggle_hive.tickets.event.cancel'), confirmText: t('move'), confirmDisabled: time === null, confirmLoading: busy, describedByContent: false, onCancel: onClose, onConfirm: move },
    error !== null && h(Note, { tone: 'attention' }, error),
    h('div', { className: styles.stack },
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-day' }, t('day')),
        h(TextInput, { id: 'hive-door-day', type: 'date', value: day, onChange: ({ target }) => setDay(target.value) })),
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-time' }, t('time')),
        h(Select, { id: 'hive-door-time', value: time, items: (offer?.times ?? []).map((one) => ({ value: one.id, label: hoursText(one, interfaceLocale()) })), onChange: setTime }),
        offer?.times.length === 0 && h(Hint, null, t('none')),
        chosen !== undefined && chosen.dearer !== 0 && h(Hint, null, chosen.dearer > 0 ? t('dearer') : t('cheaper'))),
      offer !== null && offer.people > 1 && h(SwitchRow, { id: 'hive-door-together', label: t('together', { count: offer.people }), checked: together, onChange: setTogether })));
}
