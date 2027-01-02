import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { momentOfToday } from '../../shared/moments';
import { sendForJson } from '../../shared/request';
import { Button, CopyChip, Dialog, FieldLabel, Hint, Note, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { withMachine } from './doorsModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.machines.${key}`, parameters);

/** The gates of the site that open by themselves: which do so at this door, and a new one with its key. */
export default function DoorMachines({ door, machines, accessUrl, onChanged, onClose }) {
  const [name, setName] = useState('');
  const [made, setMade] = useState(null);
  const [removing, setRemoving] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);

  const send = (method, url, body) => {
    setBusy(true);
    setError(null);

    return sendForJson(method, `/admin/api/hive/${url}`, body)
      .then((answer) => onChanged().then(() => answer))
      .catch((problem) => setError(problem.message || translate('yiggle_hive.admin.request_failed')))
      .then((answer) => {
        setBusy(false);

        return answer;
      });
  };
  const add = () => send('POST', `ticket-doors/${door.id}/machines`, { name: name.trim() }).then((answer) => {
    if (answer) {
      setMade({ name: name.trim(), key: answer.key });
      setName('');
    }
  });

  return h(Dialog, { open: true, title: `${t('title')}: ${door.name}`, cancelText: t('close'), describedByContent: false, onCancel: onClose },
    h('div', { className: styles.stack },
      error !== null && h(Note, { tone: 'attention' }, error),
      h('p', { className: styles.text }, t('text')),
      !door.opensAlone && h(Note, { tone: 'attention' }, t('choose_part')),
      made !== null && h(Note, { tone: 'info' }, h('div', { className: styles.stack },
        h('span', null, t('key_text', { name: made.name })),
        h('span', null, h('strong', null, t('address')), h('br'), h(CopyChip, { text: accessUrl })),
        h('span', null, h('strong', null, t('key')), h('br'), h(CopyChip, { text: made.key })))),
      machines.length > 0 && h('ul', { className: styles.list }, machines.map((machine) => h('li', { key: machine.id, className: styles.person },
        h('span', { className: styles.what },
          h(SwitchRow, { id: `hive-machine-${machine.id}`, label: machine.name, describedBy: `hive-machine-${machine.id}-seen`, checked: door.machines.includes(machine.id), disabled: busy || !door.opensAlone, onChange: (on) => send('PUT', `ticket-doors/${door.id}/machines`, { machines: withMachine(door.machines, machine.id, on) }) }),
          h('span', { id: `hive-machine-${machine.id}-seen`, className: styles.sub }, machine.seenAt === null ? t('never_seen') : t('seen', { moment: momentOfToday(machine.seenAt, interfaceLocale()) }))),
        removing === machine.id
          ? h('span', { className: styles.presses },
            h(Button, { small: true, variant: 'primary', disabled: busy, onClick: () => send('DELETE', `ticket-machines/${machine.id}`).then(() => setRemoving(null)) }, t('remove_sure')),
            h(Button, { small: true, onClick: () => setRemoving(null) }, t('keep')))
          : h(Button, { small: true, variant: 'ghost', disabled: busy, onClick: () => setRemoving(machine.id) }, t('remove'))))),
      door.opensAlone && h('div', null,
        h(FieldLabel, { htmlFor: 'hive-machine-name' }, t('new')),
        h(TextInput, { id: 'hive-machine-name', value: name, maxLength: 80, onChange: ({ target }) => setName(target.value) }),
        h(Hint, null, t('new_text')),
        h(Button, { small: true, icon: 'plus', disabled: busy || name.trim() === '', onClick: add }, t('add')))));
}
