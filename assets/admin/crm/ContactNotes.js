import React, { useCallback, useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceDate } from '../shared/interfaceLocale';
import { getJson, readJson, sendJson } from '../shared/request';
import { Badge, Button, FieldLabel, Select, TextArea, TextInput } from '../shared/ui';
import styles from './ContactNotes.scss';
import { inOrder, noteEndpoint, notesEndpoint, toneOf, whoOptions, WHEN_TEXTS } from './noteState';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.crm.note.${key}`, parameters);

const FOLD = 3;

const send = (method, url, body) => sendJson(method, url, body).then((response) => (response.status === 204 ? null : readJson(response)));

/** Only where there is somebody else to choose. */
function WhoSelect({ id, editors, value, onChange }) {
  return h(Select, { id, 'aria-label': t('who'), shape: 'pill', value: value ?? 0, items: whoOptions(editors, t('anybody'), t('me')), onChange });
}

function NewNote({ busy, editors, onAdd, onClose }) {
  const [text, setText] = useState('');
  const [dueOn, setDueOn] = useState('');
  const [assignedTo, setAssignedTo] = useState(0);

  return h('form', { className: styles.form, onSubmit: (event) => { event.preventDefault(); onAdd({ text, dueOn, assignedTo }); } },
    h(FieldLabel, { htmlFor: 'hive-note-text' }, t('text')),
    h(TextArea, { id: 'hive-note-text', rows: 3, maxLength: 5000, required: true, autoFocus: true, value: text, onChange: (event) => setText(event.target.value) }),
    h('div', { className: styles.actions },
      h(FieldLabel, { htmlFor: 'hive-note-due' }, t('due')),
      h(TextInput, { id: 'hive-note-due', type: 'date', className: styles.day, value: dueOn, onChange: (event) => setDueOn(event.target.value) }),
      dueOn && editors.length > 1 ? h(WhoSelect, { id: 'hive-note-who', editors, value: assignedTo, onChange: setAssignedTo }) : null,
      h(Button, { type: 'submit', variant: 'primary', small: true, disabled: busy || text.trim() === '' }, t('save')),
      h(Button, { small: true, onClick: onClose }, translate('yiggle_hive.crm.choose.cancel'))));
}

function OneNote({ note, editors, editable, onChange, onRemove }) {
  const tone = toneOf(note);

  return h('li', { className: styles.note },
    h('p', { className: styles.text }, note.text),
    h('div', { className: styles.actions },
      h('span', { className: styles.by }, [note.author, interfaceDate(note.writtenAt)].filter(Boolean).join(' · ')),
      tone ? h(Badge, { tone }, translate(WHEN_TEXTS[note.when], { date: interfaceDate(note.dueOn) })) : null,
      note.done ? h(Badge, { tone: 'success' }, t('done')) : null,
      editable && tone && editors.length > 1
        ? h(WhoSelect, { id: `hive-note-who-${note.id}`, editors, value: note.assignedTo, onChange: (id) => onChange({ ...note, assignedTo: id }) })
        : note.assignee ? h(Badge, { tone: 'neutral' }, t('for', { name: note.assignee })) : null,
      editable && note.dueOn ? h(Button, { small: true, onClick: () => onChange({ ...note, done: !note.done }) }, note.done ? t('reopen') : t('finish')) : null,
      editable ? h(Button, { small: true, iconOnly: true, icon: 'trash', onClick: onRemove }, t('remove')) : null));
}

/** What editors wrote down about somebody, with what is still to do on top. */
export default function ContactNotes({ contactId, editable }) {
  const [notes, setNotes] = useState([]);
  const [editors, setEditors] = useState([]);
  const [adding, setAdding] = useState(false);
  const [all, setAll] = useState(false);
  const [state, setState] = useState({ busy: false, error: null });
  const load = useCallback(() => getJson(notesEndpoint(contactId)).then((data) => {
    setNotes(inOrder(data.notes ?? []));
    setEditors(data.editors ?? []);
  }, () => setState({ busy: false, error: t('failed') })), [contactId]);
  useEffect(() => {
    load();
  }, [load]);
  const save = (request) => {
    setState({ busy: true, error: null });

    return request.then(load).then(() => setState({ busy: false, error: null }), () => {
      setState({ busy: false, error: t('failed') });
    });
  };
  const shown = all ? notes : notes.slice(0, FOLD);

  return h('section', { className: styles.notes, 'aria-label': t('title') },
    notes.length > 0
      ? h('ul', { className: styles.list }, ...shown.map((note) => h(OneNote, {
        key: note.id,
        note,
        editors,
        editable,
        onChange: (changed) => save(send('PUT', noteEndpoint(note.id), { text: changed.text, dueOn: changed.dueOn ?? '', done: changed.done, assignedTo: changed.assignedTo ?? 0 })),
        onRemove: () => save(send('DELETE', noteEndpoint(note.id))),
      })))
      : null,
    h('div', { className: styles.actions },
      editable && !adding ? h(Button, { small: true, icon: 'plus', onClick: () => setAdding(true) }, t('add')) : null,
      notes.length > FOLD ? h(Button, { small: true, onClick: () => setAll(!all) }, all ? t('fewer') : t('all', { count: notes.length })) : null),
    adding ? h(NewNote, { busy: state.busy, editors, onClose: () => setAdding(false), onAdd: (note) => save(send('POST', notesEndpoint(contactId), note)).then(() => setAdding(false)) }) : null,
    state.error ? h('p', { role: 'alert' }, state.error) : null);
}
