import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { readJson, sendJson } from '../shared/request';
import { Button, Note } from '../shared/ui';
import ContactPicker from './ContactPicker';
import styles from './ContactPicker.scss';
import { mergeEndpoint } from './people';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.crm.merge.${key}`, parameters);

const send = (method, contactId, body) => sendJson(method, mergeEndpoint(contactId), body).then((response) => (response.status === 204 ? null : readJson(response)));

/** Above the list: that this contact is the same person as another, or the way to say so. */
export default function ContactMerging({ contactId, mergedInto, merged, editable, onChanged }) {
  const [picking, setPicking] = useState(false);
  const [error, setError] = useState(null);
  const undo = (id) => send('DELETE', id).then(onChanged, (failure) => setError(failure.message || translate('yiggle_hive.crm.choose.failed')));

  if (mergedInto) {
    return h(Note, null, h('div', { className: styles.mergedInto },
      h('p', null, t('into', { name: mergedInto.name }), ' ', mergedInto.url ? h('a', { href: mergedInto.url }, t('open')) : null),
      editable ? h(Button, { small: true, onClick: () => undo(contactId) }, t('undo')) : null,
      error ? h('p', { role: 'alert' }, error) : null));
  }

  return h('div', { className: styles.merging },
    merged.length > 0 ? h('p', null, t('merged', { names: merged.map((person) => person.email || person.name).join(', ') })) : null,
    editable ? h(Button, { small: true, onClick: () => setPicking(true) }, t('action')) : null,
    picking
      ? h(ContactPicker, {
        title: t('title'),
        text: t('consequence'),
        confirmText: t('confirm'),
        exceptId: contactId,
        onClose: () => setPicking(false),
        onChoose: (person) => send('POST', contactId, { into: person.id }).then(() => {
          setPicking(false);
          onChanged();
        }),
      })
      : null);
}
