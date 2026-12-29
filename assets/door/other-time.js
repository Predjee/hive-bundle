import { useEffect, useState } from './vendor/hooks.js';
import { locale, t } from './page.js';
import { h } from './vendor/preact.js';
import { get, send } from './request.js';
import { Button, Field, Note, Select, Sheet, Tick } from './ui.js';
import { dayOf, hoursText } from './when.js';

const failed = (error) => error.message && error.status !== undefined ? error.message : t('door.needs_connection');

/** Somebody comes at another time, to the event or to a part with times of its own, alone or with everybody they came with. */
export function OtherTime({ url, ticket, part, slot, onMoved, onClose }) {
  const [day, setDay] = useState(dayOf(new Date(slot.from)));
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
      // To a part they go on the day they come.
      get(`${address}?${part.ownTimes ? `part=${part.id}` : `day=${day}`}`).then((found) => {
        if (!isOld) {
          setOffer(found);
          setTime(found.times[0]?.id ?? null);
        }
      }, (reason) => !isOld && setError(failed(reason)));
    }

    return () => {
      isOld = true;
    };
  }, [address, day, part.id]);

  const move = () => {
    setBusy(true);
    setError(null);
    send('PUT', address, { time, together }).then(({ tickets }) => {
      onMoved(tickets);
      onClose();
    }, (reason) => {
      setBusy(false);
      setError(failed(reason));
    });
  };
  const dearer = offer?.times.find((one) => one.id === time)?.dearer ?? 0;

  return h(Sheet, { title: t('time.title', { name: ticket.name ?? ticket.reference ?? ticket.label ?? '' }), onClose },
    error !== null && h(Note, null, error),
    !part.ownTimes && h(Field, { id: 'door-day', label: t('time.day') }, h('input', { id: 'door-day', type: 'date', value: day, onChange: ({ target }) => setDay(target.value) })),
    offer !== null && offer.times.length === 0 && h('p', { class: 'sub' }, t('time.none')),
    offer !== null && offer.times.length > 0 && h(Field, { id: 'door-time', label: t('time.time'), hint: dearer === 0 ? null : t(dearer > 0 ? 'time.dearer' : 'time.cheaper') },
      h(Select, { id: 'door-time', value: time, items: offer.times.map((one) => ({ value: one.id, label: hoursText(one, locale, t('time.all_day')) })), onChange: setTime })),
    offer !== null && offer.people > 1 && h(Tick, { id: 'door-together', label: t('time.together', { count: offer.people }), checked: together, onChange: setTogether }),
    h('div', { class: 'presses end' },
      h(Button, { onClick: onClose }, t('time.cancel')),
      h(Button, { tone: 'primary', disabled: time === null || busy, onClick: move }, t('time.move'))));
}
