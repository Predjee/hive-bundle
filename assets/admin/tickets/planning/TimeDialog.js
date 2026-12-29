import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { Button, Dialog, FieldLabel, Hint, MoneyInput, Note, SwitchRow, TextInput } from '../../shared/ui';
import { minuteOf, numberOf } from '../event/eventModel';
import tickets from '../Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

const field = (id, label, input) => h('div', { className: tickets.field }, h(FieldLabel, { htmlFor: id }, label), input);

/** One time by itself: its places, what it costs more, when it is, and whether people can choose it. */
export default function TimeDialog({ time, currency, onSave, onTell, onClose }) {
  const [value, setValue] = useState({ places: time.places, surcharge: time.surcharge, closed: time.closed, from: minuteOf(time.from), until: minuteOf(time.until) });
  const [state, setState] = useState({ busy: false, error: null });
  const change = (values) => setValue({ ...value, ...values });
  const isMoved = value.from !== minuteOf(time.from) || value.until !== minuteOf(time.until);
  const moment = (key, label) => field(`hive-time-${key}`, label, h(TextInput, { id: `hive-time-${key}`, type: 'datetime-local', value: value[key], onChange: ({ target }) => change({ [key]: target.value }) }));
  const save = () => {
    setState({ busy: true, error: null });
    onSave(time, isMoved ? value : { places: value.places, surcharge: value.surcharge, closed: value.closed })
      .catch((problem) => setState({ busy: false, error: problem.message || translate('yiggle_hive.admin.request_failed') }));
  };

  return h(Dialog, { open: true, title: t('one_time'), cancelText: translate('yiggle_hive.tickets.event.cancel'), confirmText: translate('yiggle_hive.tickets.event.save'), confirmLoading: state.busy, describedByContent: false, onCancel: onClose, onConfirm: save },
    h('div', { className: tickets.stack },
      state.error !== null && h(Note, { tone: 'attention' }, state.error),
      h('p', { className: tickets.sub }, time.taken > 0 ? t('taken', { taken: time.taken }) : t('nobody')),
      field('hive-time-places', t('each_places'), h(TextInput, { id: 'hive-time-places', type: 'number', min: 0, value: value.places ?? '', onChange: ({ target }) => change({ places: numberOf(target.value) }) })),
      time.part === null && field('hive-time-surcharge', translate('yiggle_hive.tickets.event.times_surcharge'), h(MoneyInput, { id: 'hive-time-surcharge', value: value.surcharge || undefined, currency, locale: interfaceLocale(), onChange: (surcharge) => change({ surcharge: surcharge ?? 0 }) })),
      moment('from', translate('yiggle_hive.tickets.event.part_from')),
      moment('until', translate('yiggle_hive.tickets.event.part_until')),
      time.taken > 0 && isMoved && h(Hint, null, translate('yiggle_hive.tickets.event.times_move_text', { count: time.taken })),
      !time.calledOff && h(SwitchRow, { id: 'hive-time-open', label: t('offered'), checked: !value.closed, onChange: (open) => change({ closed: !open }) }),
      h(Hint, null, t('one_time_text')),
      time.taken > 0 && h('p', { className: tickets.presses }, h(Button, { small: true, icon: 'mail', onClick: onTell }, translate('yiggle_hive.tickets.event.times_tell')))));
}
