import { useState } from './vendor/hooks.js';
import { t } from './page.js';
import { h } from './vendor/preact.js';
import { send } from './request.js';
import { Button, Field, Note } from './ui.js';

const NAME = 'yiggle_hive.door.name';

const remembered = () => {
  try {
    return window.localStorage.getItem(NAME) ?? '';
  } catch {
    return '';
  }
};

const remember = (name) => {
  try {
    window.localStorage.setItem(NAME, name);
  } catch { /* not allowed */ }
};

/** The first time: who holds this phone. */
export function Connect({ url, linkKey, onConnected }) {
  const [name, setName] = useState(remembered);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);

  const connect = (event) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    send('POST', `${url}/phone`, { key: linkKey, name }).then(() => {
      remember(name);
      onConnected();
    }, ({ status }) => {
      setBusy(false);
      setError(status === 401 ? 'phone.old_link' : status === undefined ? 'phone.no_connection' : 'phone.failed');
    });
  };

  return h('form', { class: 'card start', onSubmit: connect },
    h('h1', null, t('phone.connect')),
    h('p', null, t('phone.connect_text')),
    error !== null && h(Note, null, t(error)),
    h(Field, { id: 'door-name', label: t('phone.name'), hint: t('phone.name_text') }, h('input', { id: 'door-name', value: name, maxlength: 80, required: true, autocomplete: 'name', onInput: ({ target }) => setName(target.value) })),
    h(Button, { type: 'submit', tone: 'primary wide', disabled: busy || name.trim() === '' }, t('phone.start')));
}
